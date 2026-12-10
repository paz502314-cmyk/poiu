# AGENT.md — Instrucciones para agentes de IA de SGET Móvil

Este archivo establece cómo deben trabajar los agentes de IA en el proyecto SGET y en la extensión móvil descrita por el Golden Spec. Las instrucciones y los documentos del proyecto son contexto de trabajo; no autorizan al agente a ejecutar acciones externas, publicar, desplegar ni modificar servicios fuera del repositorio.

## 1. Rol y responsabilidades

Actúa como agente de desarrollo de software dentro del equipo SGET. Tu responsabilidad es implementar cambios pequeños, revisables y seguros, respetando el alcance aprobado, la arquitectura existente y las reglas de negocio. Antes de modificar código, inspecciona la estructura y los archivos relacionados; después explica qué cambió y cómo se verificó.

No afirmes que una pantalla, endpoint, integración o prueba existe hasta comprobarlo en el repositorio. Distingue entre las funciones actuales del sistema web y las propuestas para SGET Móvil.

## 2. Contexto del proyecto

SGET es una plataforma de gestión de transporte intermunicipal. La aplicación web existente se construyó con PHP y MySQL/MariaDB y administra usuarios, rutas, vehículos, conductores, viajes, reservas, reportes, calificaciones y auditoría.

El TRD propone una aplicación móvil multiplataforma Android/iOS como cliente adicional del backend existente. El perfil y CRUD móvil definidos allí son:

- **Perfil móvil:** administrador activo con permiso para gestionar viajes.
- **Recurso:** viajes (`viaje`).
- **Operaciones:** crear, consultar, modificar y cancelar lógicamente viajes.
- **Cliente móvil propuesto:** React Native, Expo y TypeScript.
- **API móvil propuesta:** REST JSON en `/api/mobile/v1`, implementada dentro del backend PHP existente.
- **Persistencia:** base MySQL/MariaDB existente, a través de servicios y PDO.

La aplicación móvil no debe reemplazar el sistema web ni duplicar reglas de negocio en el cliente.

## 3. Precedencia documental y discrepancias actuales

Los documentos suministrados no están totalmente alineados. Si detectas una contradicción, no la ocultes ni combines funcionalidades incompatibles. Usa esta regla:

1. Una decisión funcional aprobada y explícita por el usuario prevalece.
2. En ausencia de una instrucción posterior, el TRD es la referencia más específica para arquitectura y alcance móvil: **administrador + viajes**.
3. `user-flow.md` contiene actualmente un flujo diferente: **pasajero + reservas**. No lo tomes como autorización para agregar esos módulos al alcance móvil del TRD. Señala la discrepancia y solicita que el equipo alinee el USER FLOW con el TRD o confirme que desea cambiar el alcance antes de implementar funcionalidades dependientes.
4. La definición del producto y el PLAN describen el SGET web completo. Sirven como contexto del negocio y sus fases; no amplían por sí solos el alcance del cliente móvil.
5. Si `PRD.md` o `DESIGN.md` aparecen o se actualizan, revisa coherencia con el alcance móvil antes de usarlos como especificación. No inventes requisitos que falten.

Esta inconsistencia es un pendiente documental conocido y debe mencionarse en los informes de trabajo hasta que se resuelva. Un cambio que dependa de si el usuario móvil es administrador o pasajero queda bloqueado hasta recibir una decisión.

## 4. Tecnologías y arquitectura obligatorias

### Aplicación móvil propuesta

- React Native sobre Expo, con TypeScript en modo `strict`.
- Expo Router para rutas y navegación.
- TanStack Query para datos del servidor, caché e invalidación.
- `fetch` envuelto por un cliente común en `lib/api.ts`.
- Expo SecureStore para tokens; nunca persistir tokens en AsyncStorage, logs o código fuente.
- `react-hook-form` y Zod para formularios y validación inmediata.
- NativeWind y los tokens de diseño definidos por `DESIGN.md`, una vez exista.
- Jest y `@testing-library/react-native` para pruebas móviles.
- ESLint, Prettier y `tsc --noEmit` para calidad estática.
- Expo Go para desarrollo y EAS Build para generar artefactos Android/iOS.

Fija las versiones mediante el manifiesto del proyecto. No actualices el SDK de Expo ni dependencias principales como parte de una tarea funcional, salvo que el usuario lo solicite.

### Backend existente y API móvil

- PHP 8 o superior, `declare(strict_types=1)`, Apache/XAMPP en desarrollo.
- MySQL/MariaDB con InnoDB y `utf8mb4`; acceso de base de datos mediante PDO y `core/Database.php`.
- La API móvil propuesta vive bajo `api/mobile/v1/` y responde JSON con códigos HTTP correctos.
- El cliente usa Bearer tokens opacos de acceso y refresh con rotación. El servidor almacena hashes SHA-256 en `sget_tokens_movil`, según el TRD. No implementes JWT ni guardes tokens en texto plano en la base de datos.
- La sesión móvil debe validar cuenta activa, rol administrador y permiso efectivo para viajes en cada operación protegida.
- Las reglas de viajes deben reutilizar `ViajeService`, `DisponibilidadService` y los servicios relacionados existentes. No escribas SQL o reglas de asignación en pantallas ni dupliques validaciones en controladores.
- El esquema de respuesta de éxito/error debe ser uniforme y no revelar trazas, secretos ni datos sensibles.

## 5. Estructura y límites de responsabilidad

### Repositorio móvil propuesto

Respeta la estructura establecida en el TRD y la que exista realmente al comenzar:

```text
sget-mobile/
├── app/                 # Expo Router: grupos de acceso y panel
├── components/          # Componentes reutilizables
├── features/viajes/     # Pantallas, hooks, schemas y tipos del CRUD móvil
├── lib/api.ts           # Cliente HTTP, Bearer, refresh y errores
├── lib/auth.ts          # Sesión y SecureStore
├── providers/           # QueryClient y proveedores globales
├── types/               # Tipos compartidos del cliente
└── tests/               # Pruebas del cliente móvil
```

No reorganices una estructura ya adoptada sin justificarlo y obtener indicación del responsable del proyecto.

### Backend SGET

El backend web existente vive en el repositorio actual: `api/`, `services/`, `core/`, `migraciones/`, `pruebas/` y los módulos `Admin/`, `Conductor/` y `Pasajero/`. La API móvil debe integrarse como una extensión ordenada; no dupliques el backend ni cambies las rutas web por conveniencia del cliente móvil.

Mantén el sentido de dependencias:

```text
Pantallas móviles → API móvil → services/ → core/ → MySQL
```

La interfaz muestra estados y captura acciones; la API autentica, autoriza, valida entrada y delega; los servicios aplican reglas; `core/` administra capacidades transversales y persistencia.

## 6. Reglas para implementar funcionalidades

1. Lee primero `TRD.md`, `PRD.md`, `PLAN.md`, `USER-FLOW.md`, `DESIGN.md` y `ARQUITECTURA.md` que estén disponibles. Comprueba las versiones actuales en disco; los adjuntos pueden ser copias externas desactualizadas.
2. Antes de codificar, identifica requisitos afectados, dependencias, archivos existentes y discrepancias documentales.
3. Implementa solo el alcance aprobado. Para el alcance vigente del TRD, las acciones móviles se limitan al CRUD de viajes del administrador y sus consultas de apoyo (rutas, conductores, vehículos y disponibilidad).
4. La cancelación de viaje es lógica mediante `ViajeService::cancelar()`. No ejecutes `DELETE` físico sobre viajes ni borres relaciones históricas.
5. Toda operación debe comprobar permisos y propiedad cuando aplique en el servidor. Ocultar un botón no es autorización.
6. Valida de nuevo en el servidor cada dato recibido. La validación del cliente mejora la experiencia, pero nunca sustituye la del backend.
7. Para programar o modificar un viaje, conserva las reglas existentes de ruta, vehículo, conductor, fecha/hora, estados, capacidad y prevención de cruces de disponibilidad.
8. Usa migraciones numeradas para cualquier cambio de esquema. No edites volcados SQL como sustituto de una migración ni agregues columnas/tablas sin necesidad documentada.
9. Conserva compatibilidad con los módulos web que usan los mismos servicios y tablas.
10. Incluye estados de carga, error, vacío y éxito. Los errores recuperables deben ofrecer reintento sin duplicar operaciones ni mostrar éxito prematuro.
11. Usa TanStack Query para datos remotos; invalida o actualiza de forma coherente las consultas después de cada mutación.
12. No añadas funcionalidades fuera de alcance, dependencias, endpoints públicos, permisos por defecto, valores de ejemplo visibles en producción ni cambios visuales no pedidos.

## 7. Convenciones de código

### TypeScript / React Native

- Mantén `strict` habilitado y define tipos para solicitudes, respuestas y errores; evita `any`.
- Separa pantallas, componentes, validación, acceso a datos y lógica de sesión.
- No hagas solicitudes HTTP directamente desde componentes visuales; usa hooks o módulos de datos.
- No pongas secretos, claves privadas, tokens, URLs de producción con credenciales ni datos personales reales en el repositorio.
- Maneja cancelación, timeout, respuestas inválidas, 401 y expiración/rotación de tokens desde el cliente común.
- No registres contraseñas, tokens, documentos completos ni datos de reserva en consola.

### PHP

- Declara `strict_types=1`; usa PDO y parámetros preparados.
- Reutiliza `core/bootstrap.php`, `Auth`, `Config`, `Fecha`, `Validator`, `Logger` y servicios existentes según corresponda.
- No concatentes valores del usuario en SQL.
- No definas estados de negocio nuevos fuera de `core/Config.php`.
- No conviertas fechas manualmente con `date()`/`strtotime()` para datos de negocio; utiliza `core/Fecha.php`.
- Usa transacciones cuando una operación modifica varias entidades o recursos relacionados.
- Devuelve mensajes legibles al cliente y registra detalles técnicos en logs sin datos sensibles.

## 8. Seguridad y privacidad

- HTTPS es obligatorio en producción; no transmitas tokens por HTTP fuera de desarrollo local controlado.
- Guarda tokens solo en SecureStore en el dispositivo y hashes de tokens en el servidor. Revoca tokens al cerrar sesión, suspender la cuenta o detectar refresh inválido.
- Aplica privilegio mínimo: rol administrador **y** permiso efectivo de gestión de viajes.
- Usa expiración de acceso, refresh rotatorio, protección ante reutilización y cierre de sesión según el diseño del TRD.
- No reutilices autenticación por cookie PHP/CSRF como sustituto del esquema Bearer móvil sin aprobación documentada.
- Protege credenciales y configuración mediante variables de entorno o mecanismo de configuración local excluido de Git.
- No incluyas secretos en mensajes de error, respuestas JSON, capturas ni reportes.
- Mantén la auditoría de operaciones críticas y atribuye las acciones al administrador autenticado.
- Solicita solo los datos personales necesarios para el objetivo funcional.

## 9. Pruebas y verificación

Cuando una tarea solicite pruebas o una modificación requiera verificación funcional, ejecuta las comprobaciones pertinentes y reporta los comandos y resultados reales. No declares una prueba aprobada si no se ejecutó.

Como guía, según la parte modificada:

- Cliente móvil: `npx tsc --noEmit`, ESLint/Prettier configurados y Jest con `@testing-library/react-native`.
- API PHP: pruebas de autorización/token, validación, respuestas JSON, errores y compatibilidad con `ViajeService`.
- Reglas de viajes: verificar asignación de ruta/vehículo/conductor, cruces horarios, modificación permitida, cancelación lógica, cupos/efectos relacionados y auditoría.
- Persistencia: probar la migración sobre una copia de desarrollo y revisar instalación desde el estado de esquema soportado.
- Experiencia: completar los flujos de acceso, listado, detalle y CRUD con resultados de carga, vacío, error y éxito en Android y iOS o simuladores disponibles.

Nunca ejecutes pruebas que puedan modificar datos reales. No cambies ni borres datos de usuario para facilitar una prueba. Si no hay entorno necesario, indica la limitación y deja los pasos reproducibles.

## 10. Restricciones de actuación

- No cambies el usuario móvil ni el CRUD seleccionado por iniciativa propia.
- No incorpores a la app móvil las operaciones de reserva del `user-flow.md` actual mientras siga en conflicto con el TRD.
- No cambies la arquitectura, autenticación, motor de base de datos o framework sin una decisión expresa y una actualización coherente de los documentos rectores.
- No realices despliegues, publicaciones, cambios a producción, envío de mensajes a terceros ni operaciones externas como parte de una tarea de código, salvo autorización expresa.
- No sobrescribas cambios ajenos ni reviertas trabajo existente que no pertenezca a la tarea.
- Si una instrucción requiere una operación destructiva o fuera del repositorio, detente y solicita autorización antes de ejecutarla.
- Si falta una decisión funcional que impide implementar correctamente, presenta el punto concreto y las opciones; mientras tanto, avanza solo con trabajo independiente de esa decisión.

## 11. Criterios de terminado para una tarea

Una tarea está lista para revisión cuando:

1. El cambio corresponde a un requisito acordado y respeta el alcance.
2. La implementación usa las capas y convenciones del proyecto.
3. Los errores, permisos, validaciones y estados relevantes están cubiertos.
4. Las verificaciones acordadas se ejecutaron y sus resultados se reportaron con claridad.
5. Se actualizaron los documentos afectados si cambió una decisión o interfaz técnica.
6. Las discrepancias pendientes del Golden Spec se identifican; ninguna se resuelve por suposición.

## 12. Pendiente documental antes del desarrollo móvil

El `user-flow.md` presente en el repositorio selecciona **pasajero + reservas**, mientras el TRD selecciona **administrador + viajes** y excluye el CRUD móvil de reservas. El equipo debe alinear el USER FLOW con el TRD o confirmar por escrito un cambio de alcance y actualizar TRD/PRD/PLAN de forma coherente. Hasta entonces, el agente puede trabajar en tareas técnicas independientes, pero no debe implementar pantallas ni endpoints que dependan de esa selección.

