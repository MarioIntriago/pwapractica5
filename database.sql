CREATE DATABASE IF NOT EXISTS pwapractica5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pwapractica5;

DROP TABLE IF EXISTS tareas;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
  rol_id INT AUTO_INCREMENT PRIMARY KEY,
  rol_nombre VARCHAR(30) NOT NULL
);

INSERT INTO roles (rol_nombre) VALUES
('Administrador'),
('Gerente de proyecto'),
('Miembro del equipo');

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  `contraseña` VARCHAR(100) NOT NULL,
  rol_id INT NOT NULL,
  FOREIGN KEY (rol_id) REFERENCES roles(rol_id)
);

CREATE TABLE tareas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(50) NOT NULL,
  descripcion VARCHAR(300),
  estado VARCHAR(10) CHECK(estado IN('Pendiente', 'En proceso', 'Completado')) NOT NULL DEFAULT 'Pendiente',
  usuario_id INT NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

INSERT INTO usuarios (nombre, email, `contraseña`, rol_id) VALUES
('Administrador del sistema', 'admin@demo.com', SHA2('123456', 256), 1),
('Gerente de proyecto', 'gerente@demo.com', SHA2('123456', 256), 2),
('Miembro del equipo', 'miembro@demo.com', SHA2('123456', 256), 3);

INSERT INTO tareas (titulo, descripcion, estado, usuario_id) VALUES
('Diseñar interfaz', 'Crear la vista principal con Bootstrap 5, CSS y estructura HTML.', 'Pendiente', 3),
('Probar login', 'Verificar acceso correcto según usuario, contraseña y rol.', 'En proceso', 3);
