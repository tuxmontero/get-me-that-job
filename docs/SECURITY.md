# Seguridad y reverse proxy

## Autenticación

- Login de Filament con **rate limiting** integrado: 5 intentos por minuto y clave de throttling por usuario/IP.
- **MFA TOTP opcional** (Filament AppAuthentication) con códigos de recuperación. El secreto y los códigos se guardan cifrados con APP_KEY.
- La clave de OpenRouter se guarda cifrada y nunca se muestra completa ni se escribe en logs.
- Sesiones cifradas (SESSION_ENCRYPT=true) y cookies HttpOnly/Secure cuando se sirve por HTTPS.

## Cabeceras

`SecurityHeaders` aplica en todas las respuestas:

- X-Content-Type-Options: nosniff
- X-Frame-Options: SAMEORIGIN
- Referrer-Policy: strict-origin-when-cross-origin
- Permissions-Policy restrictiva
- Content-Security-Policy base
- Strict-Transport-Security cuando la petición es HTTPS

## Reverse proxy con TLS

La app escucha HTTP en 127.0.0.1:8091 (o el puerto de APP_PORT). Termina TLS en un proxy y reenvía a ese puerto.

### Caddy

```caddy
gmtj.example.com {
    encode gzip
    reverse_proxy 127.0.0.1:8091
}
```

Caddy obtiene el certificado automáticamente. Configura:

```dotenv
APP_URL=https://gmtj.example.com
TRUSTED_PROXIES=*
```

### Traefik

```yaml
http:
  routers:
    gmtj:
      rule: Host(`gmtj.example.com`)
      entryPoints: [websecure]
      tls:
        certResolver: letsencrypt
      service: gmtj
  services:
    gmtj:
      loadBalancer:
        servers:
          - url: http://host.docker.internal:8091
```

### Nginx Proxy Manager

- Proxy host: gmtj.example.com → http://<host>:8091.
- Activa SSL con Let's Encrypt, Force SSL y HSTS.
- Websockets support activado.

### Nginx manual

```nginx
server {
    listen 443 ssl http2;
    server_name gmtj.example.com;
    ssl_certificate     /etc/letsencrypt/live/gmtj.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/gmtj.example.com/privkey.pem;

    location / {
        proxy_pass http://127.0.0.1:8091;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
    }
}
```

## TRUSTED_PROXIES

Configura TRUSTED_PROXIES con la IP/CIDR del proxy (o `*` si solo el proxy puede alcanzar la app):

```dotenv
TRUSTED_PROXIES=127.0.0.1,10.0.0.0/8
```

`bootstrap/app.php` llama a trustProxies cuando la variable existe. Sin esto, X-Forwarded-For no se usa para limitar login ni para construir URLs HTTPS.

## Checklist antes de exponer

- [ ] APP_DEBUG=false y APP_ENV=production.
- [ ] APP_URL con https://.
- [ ] APP_KEY propia y guardada fuera del repo.
- [ ] Cambiar ADMIN_PASSWORD inicial con `gmtj:password` y activar MFA.
- [ ] Firewall: solo 80/443 públicos; 8091 solo en localhost o red del proxy.
- [ ] Backup probado y documentado.