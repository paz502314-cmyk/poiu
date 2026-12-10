# USER FLOW — SGET Móvil

## 1. Propósito y alcance

Este documento define los recorridos de la aplicación móvil SGET para la actividad Golden Spec. De acuerdo con la consigna, se delimita a **un perfil de usuario y un CRUD**:

- **Usuario seleccionado:** pasajero registrado.
- **CRUD seleccionado:** reservas de puestos en viajes publicados (crear, consultar, actualizar/cambiar cantidad de puestos y cancelar).
- **Objetivo:** que el pasajero encuentre un viaje, gestione su reserva y conozca el resultado de cada acción.

La app móvil se plantea como la experiencia del pasajero sobre el proyecto SGET existente. Los flujos administrativos y del conductor quedan fuera de este alcance. El CRUD de reservas cubre las acciones realmente ofrecidas por la aplicación web actual; eliminar se expresa como **cancelar**, porque el registro debe conservarse en el historial.

## 2. Usuario y navegación

### Perfil

**Pasajero:** persona con cuenta activa que desea consultar viajes y gestionar sus puestos. Puede acceder con documento y contraseña o Google; una persona nueva puede registrarse como pasajero.

### Mapa de pantallas

```mermaid
flowchart LR
    A[Portada / acceso] --> B[Iniciar sesión]
    A --> C[Registro de pasajero]
    B --> D[Inicio pasajero]
    C --> D
    D --> E[Viajes disponibles]
    D --> F[Mis reservas / historial]
    E --> G[Detalle del viaje]
    G --> H[Formulario de reserva]
    H --> F
    F --> I[Detalle de reserva]
    I --> J[Modificar puestos]
    I --> K[Cancelar reserva]
    I --> L[Descargar comprobante]
    F --> M[Calificar viaje finalizado]
    D --> N[Perfil / cerrar sesión]
```

La navegación principal del pasajero da acceso a **Inicio**, **Viajes**, **Mis reservas** y **Perfil**. Los destinos de navegación requieren una sesión activa. Las pantallas y acciones disponibles pueden depender de permisos, estado del viaje y estado de la reserva.

## 3. Flujo principal: encontrar un viaje y crear reserva

```mermaid
flowchart TD
    A([Abre la app]) --> B{¿Tiene sesión?}
    B -->|No| C[Portada: consultar viajes públicos o acceder]
    C --> D{¿Tiene cuenta?}
    D -->|Sí| E[Ingresar documento y contraseña o continuar con Google]
    D -->|No| F[Registrarse como pasajero]
    F --> F1[Completar datos, contraseña y aceptar política]
    F1 --> F2{¿Datos válidos y cuenta disponible?}
    F2 -->|No| F3[Mostrar errores y conservar contexto del formulario]
    F3 --> F
    F2 -->|Sí| G[Crear cuenta e iniciar sesión]
    E --> E1{¿Credenciales válidas y cuenta activa?}
    E1 -->|No| E2[Mostrar error; permitir reintentar]
    E2 --> E
    E1 -->|Sí| H[Inicio pasajero]
    G --> H
    B -->|Sí| H
    H --> I[Abrir Viajes disponibles]
    I --> J[Buscar o filtrar viajes publicados]
    J --> K[Seleccionar un viaje]
    K --> L[Revisar ruta, fecha, hora, precio y cupos]
    L --> M{¿Viaje reservable y con cupos?}
    M -->|No| M1[Informar indisponibilidad y volver al listado]
    M1 --> J
    M -->|Sí| N[Indicar cantidad de puestos]
    N --> O{¿Cantidad válida y cupos suficientes al confirmar?}
    O -->|No| O1[Mostrar validación o falta de cupos]
    O1 --> N
    O -->|Sí| P[Confirmar solicitud de reserva]
    P --> Q{¿Servidor confirma la operación?}
    Q -->|No| Q1[Mostrar error recuperable y permitir reintentar]
    Q1 --> L
    Q -->|Sí| R[Mostrar reserva creada y su estado]
    R --> S[Detalle de reserva / Mis reservas]
    S --> T([Fin: pasajero puede gestionar la reserva])
```

### Resultado esperado

La reserva queda asociada al pasajero y al viaje, se actualizan los cupos y se muestra su estado. Si la solicitud no se completa, la app informa el motivo sin presentar una reserva como confirmada.

## 4. CRUD de reservas: consultar, actualizar y cancelar

```mermaid
flowchart TD
    A[Inicio pasajero] --> B[Abrir Mis reservas]
    B --> C[Consultar lista e historial]
    C --> D[Seleccionar una reserva propia]
    D --> E[Ver viaje, puestos, estado y acciones disponibles]
    E --> F{¿Qué acción desea realizar?}
    F -->|Consultar| G[Ver detalle o descargar comprobante]
    F -->|Actualizar puestos| H{¿Reserva y viaje permiten cambios?}
    H -->|No| I[Informar que ya no es modificable]
    H -->|Sí| J[Editar cantidad de puestos]
    J --> K{¿Cantidad válida y cupos disponibles?}
    K -->|No| L[Mostrar validación y mantener valor anterior]
    L --> J
    K -->|Sí| M[Confirmar modificación]
    M --> N{¿Actualización exitosa?}
    N -->|No| O[Informar error; conservar reserva previa]
    N -->|Sí| P[Mostrar resumen actualizado]
    F -->|Cancelar| Q{¿Cancelación permitida?}
    Q -->|No| R[Informar motivo: estado o límite de tiempo]
    Q -->|Sí| S[Solicitar confirmación]
    S --> T{¿Confirma?}
    T -->|No| E
    T -->|Sí| U[Cancelar reserva]
    U --> V{¿Cancelación exitosa?}
    V -->|No| W[Informar error y mantener estado vigente]
    V -->|Sí| X[Mostrar reserva cancelada y liberar cupos según reglas]
    P --> C
    G --> C
    I --> C
    O --> C
    R --> C
    W --> C
    X --> C
```

### Reglas de navegación y validación

1. **Propiedad:** el pasajero solo consulta y modifica sus propias reservas.
2. **Disponibilidad:** antes de crear o aumentar puestos se vuelven a validar los cupos; el listado puede quedar desactualizado mientras la persona decide.
3. **Cantidad:** debe ser un entero positivo, dentro de los límites del viaje y de la reserva.
4. **Actualización:** si falla, se conserva el estado anterior y se explica el problema.
5. **Cancelación:** requiere confirmación explícita y solo procede cuando las reglas de negocio lo permiten. Se conserva el registro con estado cancelado para consulta histórica.
6. **Reintento:** los errores temporales permiten volver a intentar sin duplicar una reserva ni mostrar un resultado no confirmado.

### Resultado esperado

El pasajero ve la lista vigente de reservas, puede inspeccionar el detalle y conoce si el cambio de puestos o la cancelación se aplicó. El historial mantiene las reservas canceladas identificadas como tales.

## 5. Flujos complementarios del pasajero

### Comprobante

```mermaid
flowchart LR
    A[Mis reservas] --> B[Seleccionar reserva propia]
    B --> C{¿Comprobante disponible?}
    C -->|Sí| D[Generar o abrir comprobante]
    D --> E[Descargar / compartir desde el dispositivo]
    C -->|No| F[Mostrar mensaje y volver al detalle]
```

El comprobante corresponde únicamente a una reserva propia. Si la generación falla, se informa el error y se conserva el acceso al detalle.

### Calificación de viaje

```mermaid
flowchart TD
    A[Mis reservas / historial] --> B[Seleccionar viaje finalizado]
    B --> C{¿Cumple las condiciones para calificar?}
    C -->|No| D[No ofrecer la acción y explicar el estado]
    C -->|Sí| E[Elegir calificación y escribir comentario opcional]
    E --> F{¿Datos válidos?}
    F -->|No| G[Marcar campos por corregir]
    G --> E
    F -->|Sí| H[Enviar calificación]
    H --> I{¿Guardado correcto?}
    I -->|No| J[Informar error y permitir reintentar]
    I -->|Sí| K[Mostrar confirmación]
```

Este flujo es complementario al CRUD de reservas; no amplía el perfil seleccionado.

## 6. Excepciones transversales

| Situación | Respuesta de la app | Continuación |
|---|---|---|
| Sesión vencida | Avisar que debe volver a autenticarse | Tras el acceso, dirigir a inicio y permitir reabrir viajes o reservas |
| Cuenta inactiva o credenciales incorrectas | Mensaje de acceso sin exponer si el documento está registrado | Reintentar o usar el método de acceso habilitado |
| Sin conexión o error del servidor | Mostrar estado de error y acción para reintentar | Mantener la pantalla y los datos locales no sensibles del formulario cuando sea posible |
| Viaje dejó de estar disponible | Informar y refrescar el listado | Elegir otro viaje |
| Cupos cambiaron durante la solicitud | No crear la reserva; indicar disponibilidad actualizada | Ajustar cantidad o elegir otro viaje |
| Token o formulario vencido | Solicitar recarga/reenvío seguro | Volver a intentar la acción |
| Reserva de otro pasajero | Rechazar la operación | Volver a la lista de reservas propias |
| Acción no permitida por estado o tiempo | Explicar que ya no es posible realizarla | Consultar detalle e historial |

## 7. Trazabilidad del recorrido

| Capacidad del alcance | Pantallas involucradas | Acción / resultado observable |
|---|---|---|
| Acceder o registrarse | Portada, acceso, registro | Sesión de pasajero iniciada o errores corregibles |
| Crear reserva | Viajes, detalle de viaje, formulario | Reserva propia creada con estado visible |
| Consultar reserva | Mis reservas, detalle | Estado, viaje y cantidad de puestos visibles |
| Actualizar reserva | Detalle, edición de puestos | Cantidad actualizada solo tras confirmación del servidor |
| Cancelar reserva | Detalle, confirmación | Estado cancelado visible en historial |
| Descargar comprobante | Detalle de reserva | Archivo/comprobante disponible para el usuario |
| Calificar viaje elegible | Historial, calificación | Confirmación de calificación guardada |

## 8. Correspondencia con el proyecto existente

Estos recorridos se basan en las pantallas y operaciones del pasajero presentes en el sistema SGET: `Pasajero/pasajero.php`, `Pasajero/viajes_pasajero.php`, `Pasajero/procesar_reserva.php`, `Pasajero/historial_pasajero.php`, `Pasajero/modificar_reserva.php`, `Pasajero/cancelar_reserva.php` y `Pasajero/generar_ticket.php`. Los nombres de pantallas móviles son conceptuales; el documento especifica la experiencia móvil solicitada por la actividad sin afirmar que ya existe una app nativa.

