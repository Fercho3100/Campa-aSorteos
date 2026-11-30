# Dominio propio por campaña

Cada campaña puede tener su dominio (`campaigns.custom_domain`, se configura en el panel → General).
En ese dominio se sirve solo esa campaña: `promo.marca.cr/` es la landing, `/registro`, `/participar`,
`/resultado/{id}` y `/bases` funcionan igual que bajo `/c/{slug}`. El panel y las demás campañas dan 404.

Lo resuelve `App\Http\Middleware\ServeCampaignDomain` (reescribe la ruta a `/c/{slug}` antes del ruteo).

## Lo que hace la marca

Un registro DNS **CNAME** de su dominio hacia el dominio de la plataforma (el de `APP_URL`).
Para un dominio raíz (`marca.cr`, sin subdominio) se necesita ALIAS/ANAME o un registro A a la IP del servidor.

## Lo que hace la plataforma: HTTPS automático

Recomendado: [Caddy](https://caddyserver.com) con certificados *on demand*. Caddy pregunta a la app si el dominio
es de una campaña antes de pedir el certificado (así nadie puede hacerle emitir certificados para cualquier dominio):

```caddyfile
{
    on_demand_tls {
        ask http://127.0.0.1:8000/tls/allowed
    }
}

# Dominio de la plataforma (panel + /c/{slug})
promos.example.com {
    reverse_proxy 127.0.0.1:8000
}

# Cualquier otro dominio: dominios propios de campañas
https:// {
    tls {
        on_demand
    }
    reverse_proxy 127.0.0.1:8000
}
```

`GET /tls/allowed?domain=x` responde 200 solo si `x` es el dominio de una campaña (404 si no).

## Notas

- El mapeo dominio → campaña se cachea 10 minutos y se invalida al guardar la campaña.
- Las cookies de sesión son por dominio: alguien registrado en `/c/{slug}` no lo está en el dominio propio.
- Los correos usan `Campaign::publicUrl()` (el dominio propio si existe).
