# daryza-core

## Recuperar una cuenta si se pierde la verificación en dos pasos

La verificación en dos pasos (2FA) es obligatoria en el panel. Si un usuario pierde su
teléfono **y** también sus códigos de recuperación, no puede recuperar la cuenta solo:
desde el login no hay forma de saltarse la 2FA (si la hubiera, no protegería nada).

1. **Verificar la identidad** del usuario por un canal distinto al correo (llamada, en persona).
2. **Reiniciar su 2FA**, de una de estas dos formas:
    - **Desde el panel** (recomendado): *Usuarios* → botón del escudo (**Reiniciar verificación
      en dos pasos**) en la fila del usuario. No se puede reiniciar la propia, y la de un super
      administrador solo la reinicia otro super administrador.
    - **Desde el servidor**, si no hay otro administrador disponible:

        ```bash
        php artisan admin:reset-mfa correo@daryza.com --by=quien-autoriza@daryza.com
        # con Docker:
        docker compose exec app php artisan admin:reset-mfa correo@daryza.com --by=quien-autoriza@daryza.com
        ```

3. **Al usuario le llega un correo de aviso** con el enlace para entrar al panel. Entra con su
   correo y **su misma contraseña**, y el panel le obliga a configurar la 2FA de nuevo.

> El reinicio **no cambia la contraseña** y el correo **nunca incluye una contraseña**. Si el
> usuario tampoco la recuerda, el mismo correo trae el enlace de «¿Olvidaste tu contraseña?»
> para crear una nueva. Cada reinicio queda en el log de seguridad (`mfa.reset`, con quién lo hizo).
>
> El correo se envía por la cola: el worker (`queue`) tiene que estar corriendo.

### Otros comandos de usuarios

| Comando | Qué hace |
| --- | --- |
| `php artisan admin:create-user {email} "{nombre}"` | Crea un usuario y le envía por correo un **enlace** para definir su contraseña. En su primer acceso configura la 2FA. |
| `php artisan admin:reset-mfa {email} --by=...` | Reinicia la 2FA (teléfono perdido). No toca la contraseña. |
| `php artisan admin:deactivate {email} --by=...` | Desactiva un usuario (no puede entrar). |
