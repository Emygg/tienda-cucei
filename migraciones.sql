-- Fase 3.1: Tabla temporal para registro con enlace de verificación
CREATE TABLE IF NOT EXISTS clientes_temp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol VARCHAR(50) DEFAULT 'comprador',
    tipo_usuario VARCHAR(50) DEFAULT 'comprador',
    token_verificacion VARCHAR(255) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fase 3.2: Agregar código de verificación a la tabla temporal
ALTER TABLE clientes_temp ADD COLUMN codigo_verificacion VARCHAR(6);
ALTER TABLE clientes_temp ADD COLUMN expiracion_codigo TIMESTAMP;

-- Fase 3.3: Magic Links para login (SSO), sin contraseñas
CREATE TABLE IF NOT EXISTS login_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expiracion TIMESTAMP NOT NULL,
    usado BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);

-- Eliminar el uso de contraseñas de las tablas de usuarios
ALTER TABLE clientes DROP COLUMN password;
ALTER TABLE clientes_temp DROP COLUMN password;
