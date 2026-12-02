# Manual de usuario — Recuperación, confirmación y preferencias

## 1. Recuperar una contraseña

1. Abre la pantalla de inicio de sesión.
2. Selecciona **Olvidé mi contraseña**.
3. Escribe tu correo electrónico.
4. Presiona **Enviar instrucciones**.
5. El sistema mostrará siempre un mensaje genérico.
6. Revisa tu bandeja de entrada o el capturador de correo del entorno de pruebas.
7. Abre el enlace antes de que expire.
8. Escribe una nueva contraseña y confírmala.
9. Presiona **Restablecer contraseña**.
10. Inicia sesión nuevamente.

El mensaje genérico no confirma si el correo está registrado.

## 2. Requisitos de la nueva contraseña

De forma predeterminada:

- mínimo 12 caracteres;
- máximo 128 caracteres;
- al menos una mayúscula;
- al menos una minúscula;
- al menos un número;
- al menos un símbolo;
- no contener el nombre del usuario;
- no contener la parte principal del correo;
- ser diferente de la contraseña actual.

## 3. Enlace inválido o expirado

El enlace deja de funcionar cuando:

- ya fue utilizado;
- expiró;
- se solicitó otro enlace posterior;
- fue revocado por un fallo de entrega;
- la cuenta fue desactivada;
- el token fue modificado.

Regresa a **Olvidé mi contraseña** y solicita uno nuevo.

## 4. Cambiar la contraseña desde el perfil

1. Inicia sesión.
2. Abre **Mi perfil**.
3. En la sección de contraseña escribe:
   - contraseña actual;
   - nueva contraseña;
   - confirmación.
4. Presiona el botón de solicitud.
5. SIGIMO enviará un enlace al correo de tu cuenta.
6. La contraseña anterior continuará funcionando hasta confirmar.
7. Abre el enlace y presiona **Confirmar cambio**.
8. El sistema cerrará las sesiones anteriores.
9. Inicia sesión con la nueva contraseña.

No compartas el enlace. Es temporal y de un solo uso.

## 5. Notificación de cambio

Después de actualizarse la contraseña, recibirás una notificación con:

- fecha y hora;
- origen del cambio;
- dirección IP observada;
- aviso de invalidación de sesiones.

Si no reconoces la acción, contacta inmediatamente al administrador.

## 6. Preferencias

Abre **Preferencias** desde el menú del usuario.

### Tema

- **Automático:** sigue la preferencia del sistema operativo.
- **Claro:** fuerza el tema claro.
- **Oscuro:** fuerza el tema oscuro.

### Registros por página

Opciones:

```text
10, 15, 25, 50 o 100
```

Se usa como valor inicial en:

- categorías;
- productos;
- almacenes;
- existencias;
- movimientos;
- Kardex.

### Densidad

- **Cómoda:** más espacio vertical.
- **Compacta:** filas más pequeñas para mostrar más datos.

### Último almacén

SIGIMO recuerda el último almacén seleccionado en formularios operativos. Puedes eliminar esa preferencia desde la pantalla de preferencias.

## 7. Guardar preferencias

1. Selecciona los valores.
2. Presiona **Guardar preferencias**.
3. La interfaz actualizará la cookie mediante Fetch API.
4. El tema puede aplicarse inmediatamente.
5. Las siguientes pantallas usarán la paginación y densidad elegidas.

## 8. Restablecer preferencias

Presiona **Restablecer**. SIGIMO eliminará la cookie y volverá a:

```text
Tema: automático
Registros: 15
Densidad: cómoda
Último almacén: ninguno
```

## 9. Privacidad de la cookie

La cookie solo contiene preferencias. No almacena:

- contraseña;
- correo;
- permisos;
- roles;
- credenciales;
- token de sesión;
- enlace de recuperación.

## 10. Problemas frecuentes

### No recibí el correo

- espera unos instantes;
- revisa correo no deseado;
- confirma con el administrador que SMTP está configurado;
- en laboratorio, revisa Mailpit o `storage/mail`;
- no solicites repetidamente porque existe un límite temporal.

### El tema no cambia

- guarda las preferencias;
- recarga la página;
- habilita cookies del mismo sitio;
- elimina la cookie y vuelve a guardar.

### La sesión terminó después de cambiar la contraseña

Es el comportamiento esperado. SIGIMO invalida las sesiones anteriores para proteger la cuenta.
