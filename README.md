# Sistema de Gestión de Mantenimiento de Equipos y Soporte Técnico

Aplicación web académica desarrollada por el **Grupo E** con **PHP** y **MySQL/MariaDB** usando **PDO** (PHP Data Objects). El sistema gestiona el ciclo completo de atención técnica de un taller o área de soporte: desde registrar al cliente y su equipo hasta abrir un ticket, registrar diagnósticos/avances, cambiar estados y cerrar el caso conservando su historial.

---

## Tabla de contenidos

1. [Cómo funciona el sistema por dentro](#cómo-funciona-el-sistema-por-dentro)
2. [Modelo relacional y reglas de negocio](#modelo-relacional-y-reglas-de-negocio)
3. [Estructura de carpetas y responsabilidad de cada archivo](#estructura-de-carpetas-y-responsabilidad-de-cada-archivo)
4. [Recorrido técnico del flujo (petición, lógica y base de datos)](#recorrido-técnico-del-flujo-petición-lógica-y-base-de-datos)
5. [Manejo de errores, transacciones y validación](#manejo-de-errores-transacciones-y-validación)
6. [Despliegue en entorno local (Laragon / XAMPP)](#despliegue-en-entorno-local-laragon--xampp)
7. [Guía de pruebas funcionales](#guía-de-pruebas-funcionales)

---

## Cómo funciona el sistema por dentro

La aplicación no usa un framework pesado ni rutas complejas: cada vista `.php` representa una pantalla funcional que incluye su archivo de lógica correspondiente (`logica/*_crud.php`) y `logica/utilidades.php`.

1. **La vista recibe la petición (`GET` o `POST`):**
   - Si llega un `POST` (por ejemplo, guardar un cliente, registrar un equipo, crear un ticket o actualizar un estado), la vista llama a la función correspondiente de `logica/`.
   - La función valida los datos, ejecuta consultas preparadas en PDO (y transacciones cuando hay más de una escritura) y devuelve un arreglo asociativo con estructura `['ok' => bool, 'mensaje' => string]`.
2. **La vista consulta los datos actualizados:**
   - Después de procesar el `POST` (o en una carga normal por `GET`), la vista vuelve a consultar los registros vigentes para reflejar cambios o filtros en pantalla.
3. **Renderizado seguro:**
   - Los textos mostrados al usuario pasan por `e()` (basada en `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) y los identificadores numéricos se fuerzan a `(int)`.

---

## Modelo relacional y reglas de negocio

A nivel de dominio, el sistema trabaja sobre tres entidades principales y un historial de seguimiento:

- **Cliente:** almacena identificación (`cedula`), nombre completo (`nombres`), contacto (`telefono`, `correo`) y fecha de registro. Se valida longitud y formato, evitando duplicados por restricciones `UNIQUE`.
- **Equipo:** pertenece a un cliente (`id_cliente`) e identifica el dispositivo (`tipo_equipo`, `marca`, `modelo`, `numero_serie`) junto con `observaciones` iniciales. Desde la tabla de equipos se puede saltar directamente a abrir un ticket con ese equipo preseleccionado.
- **Ticket:** se abre sobre un equipo (`id_equipo`) con `descripcion_falla`, un `estado_actual` y fechas de ingreso y cierre (`fecha_cierre`).
  - **Regla de ticket activo único:** un equipo no puede tener más de un ticket abierto/en curso simultáneamente (mientras su estado sea distinto de *Entregado*).
  - **Estados permitidos (`ESTADOS_TICKET`):**
    1. `Recibido`
    2. `En diagnóstico`
    3. `En reparación`
    4. `Listo para entrega`
    5. `Entregado` (`ESTADO_CIERRE`)
  - **Regla de cierre y bloqueo:** al cambiar un ticket a *Entregado*, es obligatorio registrar el trabajo realizado, se asigna la fecha de cierre y el ticket queda cerrado para no admitir más cambios posteriores.
- **Historial / Diagnósticos:** cada actualización de estado o avance guarda un registro cronológico con la fecha, el estado registrado, el detalle del diagnóstico/avance y el trabajo realizado.

---

## Estructura de carpetas y responsabilidad de cada archivo

```text
soporte_tecnico/
├── assets/
│   ├── css/
│   │   └── styles.css                  # Diseño general, foco accesible, alertas, chips de estado y tablas
│   └── js/
│       └── validaciones.js             # Validaciones previas por formulario y confirmación al cerrar ticket
├── bd/
│   └── bd_soporte_tecnico.sql          # Creación de base de datos, tablas, relaciones y utf8mb4
├── config/
│   ├── conexion.php                    # Crea la instancia $pdo (PDO) y maneja fallos de conexión
│   └── errores.php                     # Registra errores en log, muestra avisos limpios y captura excepciones
├── logica/
│   ├── clientes_crud.php               # registrarCliente(), listarClientes(), listarClientesBasico()
│   ├── equipos_crud.php                # registrarEquipo(), listarEquipos()
│   ├── tickets_crud.php                # crearTicket(), listarTickets(), obtenerTicket(), cambiarEstadoTicket(), listarHistorial()
│   └── utilidades.php                  # ESTADOS_TICKET, ESTADO_CIERRE, e(), claseEstado()
├── vistas/
│   ├── cligentes/
│   │   └── registrar_clientes.php      # Alta de clientes, buscador y tabla con enlace a sus equipos
│   ├── compartido/
│   │   └── menu.php                    # Menú común con marca de vista activa (claseMenu, aria-current)
│   ├── equipos/
│   │   └── registrar_equipos.php       # Alta de equipos, filtro por cliente y enlace "Abrir ticket"
│   └── tickets/
│       ├── registrar_tickets.php       # Apertura de tickets, filtro por estado y tabla general
│       └── seguimiento_ticket.php      # Detalle del caso, formulario de cambio de estado e historial
├── index.html                          # Portada descriptiva de secciones, flujo y referencia de estados
└── README.md