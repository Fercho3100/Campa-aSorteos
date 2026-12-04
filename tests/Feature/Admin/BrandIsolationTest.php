<?php

namespace Tests\Feature\Admin;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Actions\Participation\SubmitInvoice;
use App\Enums\ActivationMethod;
use App\Enums\AwardStatus;
use App\Enums\InvoiceStatus;
use App\Filament\Resources\Awards\Pages\ListAwards;
use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Filament\Resources\Campaigns\Pages\ListCampaigns;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Http\Controllers\Admin\InvoicePhotoController;
use App\Models\Award;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Invoice;
use App\Models\User;
use Filament\Actions\Exports\ExportDispatcher;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\BuildsCampaigns;
use Tests\TestCase;
use Throwable;

/**
 * Un usuario de la marca A no puede ver ni modificar nada de la marca B:
 * ni por el listado, ni por URL directa, ni ejecutando acciones de Livewire.
 */
class BrandIsolationTest extends TestCase
{
    use BuildsCampaigns, RefreshDatabase;

    private Brand $brandA;

    private Brand $brandB;

    private Campaign $campaignA;

    private Campaign $campaignB;

    private Invoice $invoiceA;

    private Invoice $invoiceB;

    private User $userA;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        [$this->brandA, $this->campaignA, $this->invoiceA] = $this->brandWithWinningInvoice('marca-a');
        [$this->brandB, $this->campaignB, $this->invoiceB] = $this->brandWithWinningInvoice('marca-b');

        $this->userA = User::factory()->create();
        $this->userA->brands()->attach($this->brandA);
    }

    private function brandWithWinningInvoice(string $slug): array
    {
        $brand = Brand::create(['name' => strtoupper($slug), 'slug' => $slug]);
        $campaign = $this->campaign(['brand_id' => $brand->id, 'activation_method' => ActivationMethod::Invoice, 'win_probability' => 1]);
        $this->prize($campaign, total: 5, todayQuota: 5);

        $result = app(SubmitInvoice::class)->handle(
            $campaign,
            $this->participant($campaign, "id-{$slug}"),
            ['invoice_number' => "F-{$slug}"],
            UploadedFile::fake()->image("{$slug}.jpg", 300, 400),
        );

        return [$brand, $campaign, $result->entry->invoice];
    }

    /** Contexto de panel como lo deja el middleware de Filament para la marca A. */
    private function actingInPanelAs(User $user, Brand $tenant): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant($tenant);
        Filament::bootCurrentPanel();
    }

    public function test_cannot_enter_other_brand_panel(): void
    {
        $this->actingAs($this->userA)->get('/admin/marca-a')->assertOk();
        $this->actingAs($this->userA)->get('/admin/marca-b')->assertNotFound();
        $this->actingAs($this->userA)->get('/admin/marca-b/campanas')->assertNotFound();
    }

    public function test_cannot_open_other_brand_records_by_url_inside_own_tenant(): void
    {
        $this->actingAs($this->userA)->get("/admin/marca-a/campanas/{$this->campaignA->slug}/edit")->assertOk();
        $this->actingAs($this->userA)->get("/admin/marca-a/campanas/{$this->campaignB->slug}/edit")->assertNotFound();

        $this->actingAs($this->userA)->get("/admin/marca-a/facturas/{$this->invoiceA->id}")->assertOk();
        $this->actingAs($this->userA)->get("/admin/marca-a/facturas/{$this->invoiceB->id}")->assertNotFound();
    }

    public function test_lists_only_show_own_brand_records(): void
    {
        $this->actingInPanelAs($this->userA, $this->brandA);

        Livewire::test(ListCampaigns::class)
            ->assertCanSeeTableRecords([$this->campaignA])
            ->assertCanNotSeeTableRecords([$this->campaignB]);

        Livewire::test(ListInvoices::class)
            ->assertCanSeeTableRecords([$this->invoiceA])
            ->assertCanNotSeeTableRecords([$this->invoiceB]);

        Livewire::test(ListAwards::class)
            ->assertCanSeeTableRecords([$this->invoiceA->entry->award])
            ->assertCanNotSeeTableRecords([$this->invoiceB->entry->award]);
    }

    public function test_cannot_mount_other_brand_records_in_livewire(): void
    {
        $this->actingInPanelAs($this->userA, $this->brandA);

        $this->assertMountFails(fn () => Livewire::test(EditCampaign::class, ['record' => $this->campaignB->slug]));
        $this->assertMountFails(fn () => Livewire::test(ViewInvoice::class, ['record' => $this->invoiceB->id]));
    }

    public function test_cannot_review_or_deliver_other_brand_records(): void
    {
        // Se carga antes de entrar al panel: dentro, el scope de tenancy ya no lo encuentra.
        $awardB = $this->invoiceB->entry->award;
        $this->actingInPanelAs($this->userA, $this->brandA);
        $this->assertNull(Award::find($awardB->id), 'El scope de tenancy debe ocultar el premio de la marca B');

        foreach ([
            [ListInvoices::class, 'approve', $this->invoiceB, []],
            [ListInvoices::class, 'reject', $this->invoiceB, ['reason' => 'x']],
            [ListAwards::class, 'validate', $awardB, []],
        ] as [$page, $action, $record, $data]) {
            try {
                Livewire::test($page)->callAction(TestAction::make($action)->table($record), $data);
            } catch (Throwable) {
                // Que falle también es aceptable: lo importante es que no cambie nada.
            }
        }

        $this->assertSame(InvoiceStatus::Pending, Invoice::withoutGlobalScopes()->find($this->invoiceB->id)->status);
        $this->assertSame(AwardStatus::PendingValidation, Award::withoutGlobalScopes()->find($awardB->id)->status);

        // Control: la misma acción sí funciona sobre la marca propia.
        Livewire::test(ListInvoices::class)->callAction(TestAction::make('approve')->table($this->invoiceA));
        $this->assertSame(InvoiceStatus::Approved, $this->invoiceA->fresh()->status);
    }

    /**
     * El Exporter corre en un worker de cola, sin panel ni tenant: el scope global de
     * Filament no aplica ahí. La consulta serializada debe llevar el filtro de marca explícito.
     */
    public function test_exports_run_outside_the_panel_only_contain_own_brand(): void
    {
        // Captura la consulta que Filament manda a la cola en lugar de despacharla.
        $dispatcher = new class
        {
            public ?string $query = null;

            public function dispatch(...$args): void
            {
                $this->query = $args['serializedQuery'];
            }
        };
        $this->app->instance(ExportDispatcher::class, $dispatcher);
        $this->actingInPanelAs($this->userA, $this->brandA);

        Livewire::test(ListAwards::class)->callAction('export');

        $serialized = $dispatcher->query;
        $this->assertNotNull($serialized, 'No se despachó la exportación');

        Filament::setCurrentPanel(null); // como en el worker
        $this->assertSame(2, Award::count(), 'Fuera del panel el scope de tenancy no debe aplicar (si no, el test no prueba nada)');
        $ids = EloquentSerializeFacade::unserialize($serialized)->pluck('awards.id')->all();

        $this->assertSame([Award::withoutGlobalScopes()->where('campaign_id', $this->campaignA->id)->value('id')], $ids);
    }

    public function test_policies_deny_other_brand(): void
    {
        $this->assertTrue($this->userA->can('update', $this->campaignA));
        $this->assertFalse($this->userA->can('view', $this->campaignB));
        $this->assertFalse($this->userA->can('update', $this->campaignB));
        $this->assertFalse($this->userA->can('update', $this->invoiceB));
        $this->assertFalse($this->userA->can('update', $this->invoiceB->entry->award));
        $this->assertFalse($this->userA->can('forceDelete', $this->campaignA));
    }

    public function test_invoice_photo_requires_signature_login_and_brand_access(): void
    {
        $urlA = InvoicePhotoController::url($this->invoiceA);
        $urlB = InvoicePhotoController::url($this->invoiceB);

        $this->get($urlA)->assertRedirect(); // sin sesión → login
        $this->actingAs($this->userA)->get($urlA)->assertOk();
        $this->actingAs($this->userA)->get($urlB)->assertForbidden(); // URL válida, marca ajena
        $this->actingAs($this->userA)->get(route('admin.invoices.photo', $this->invoiceA))->assertForbidden(); // sin firma
    }

    public function test_super_admin_can_enter_every_brand(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get('/admin/marca-a/campanas')->assertOk();
        $this->actingAs($admin)->get('/admin/marca-b/campanas')->assertOk();
        $this->actingAs($admin)->get("/admin/marca-b/facturas/{$this->invoiceB->id}")->assertOk();
    }

    private function assertMountFails(callable $mount): void
    {
        try {
            // Livewire convierte el 404 del mount en el estado de la respuesta de prueba.
            $mount()->assertNotFound();

            return;
        } catch (Throwable $e) {
            $this->assertTrue(
                $e instanceof ModelNotFoundException
                    || $e instanceof NotFoundHttpException
                    || $e instanceof AuthorizationException,
                'Excepción inesperada: '.$e::class.' '.$e->getMessage(),
            );

            return;
        }

        $this->fail('Se pudo abrir un registro de otra marca.');
    }
}
