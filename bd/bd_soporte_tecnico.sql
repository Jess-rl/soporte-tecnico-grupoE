-- ============================================================================
-- Base de datos: bd_soporte_tecnico
-- Proyecto: Gestión de mantenimiento de equipos y soporte técnico (Grupo E)
-- Motor: MySQL / MariaDB (XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS bd_soporte_tecnico
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bd_soporte_tecnico;

-- (Parte 3) Forzamos UTF-8 en la importación para que los estados con tilde
-- ('En diagnóstico', 'En reparación') se guarden bien aunque se importe por consola
SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- Tabla: Clientes
-- Almacena los datos básicos de los propietarios de los equipos (RF-01 / RF-02)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS Clientes (
    id_cliente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(120) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    correo VARCHAR(120) NOT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Tabla: Equipos
-- Registra los dispositivos vinculados a un cliente (1:N con Clientes) (RF-03)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS Equipos (
    id_equipo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT UNSIGNED NOT NULL,
    tipo_equipo VARCHAR(60) NOT NULL,
    marca VARCHAR(60) NOT NULL,
    modelo VARCHAR(80) NOT NULL,
    numero_serie VARCHAR(100) NOT NULL,
    observaciones TEXT NULL,
    CONSTRAINT fk_equipos_cliente
        FOREIGN KEY (id_cliente) REFERENCES Clientes(id_cliente)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Tabla: Tickets
-- Registra cada orden de soporte asociada a un equipo (1:N con Equipos) (RF-04 / RF-05)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS Tickets (
    id_ticket INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT UNSIGNED NOT NULL,
    descripcion_falla TEXT NOT NULL,
    fecha_ingreso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado_actual ENUM(
        'Recibido',
        'En diagnóstico',
        'En reparación',
        'Listo para entrega',
        'Entregado'
    ) NOT NULL DEFAULT 'Recibido',
    fecha_cierre DATETIME NULL,
    CONSTRAINT fk_tickets_equipo
        FOREIGN KEY (id_equipo) REFERENCES Equipos(id_equipo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- Tabla: Diagnósticos
-- Guarda el historial técnico y cambios de estado por ticket (1:N con Tickets) (RF-06)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS Diagnosticos (
    id_diagnostico INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_ticket INT UNSIGNED NOT NULL,
    detalle_diagnostico TEXT NOT NULL,
    trabajo_realizado TEXT NULL,
    estado_registrado ENUM(
        'Recibido',
        'En diagnóstico',
        'En reparación',
        'Listo para entrega',
        'Entregado'
    ) NOT NULL,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_diagnosticos_ticket
        FOREIGN KEY (id_ticket) REFERENCES Tickets(id_ticket)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;
