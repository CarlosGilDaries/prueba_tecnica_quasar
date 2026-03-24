# Project Management API

Una API REST moderna y robusta para la gestión integral de proyectos, tareas y usuarios. Construida con Symfony 6.4 y arquitectura orientada a APIs RESTful con autenticación JWT.

## 🎯 Características

- **Gestión de Proyectos**: Crear, editar, listar y eliminar proyectos con control de fechas
- **Gestión de Tareas**: Asignar tareas a proyectos con estados (Pendiente, En progreso, Completada)
- **Sistema de Usuarios**: Registro, autenticación segura y perfiles de usuario
- **Autenticación JWT**: Tokens seguros para proteger endpoints de la API
- **Validación Robusta**: Restricciones y validaciones en todos los campos
- **Serialización JSON**: Grupos de normalización para respuestas API optimizadas
- **Persistencia con ORM**: Doctrine ORM para operaciones de base de datos

## 🛠️ Tecnologías

| Categoría     | Tecnología                        |
| ------------- | --------------------------------- |
| Framework     | Symfony 6.4                       |
| Lenguaje      | PHP 8.1+                          |
| Base de Datos | MySQL/PostgreSQL (Doctrine ORM)   |
| Autenticación | JWT (LexikJWTAuthenticatioBundle) |
| Validación    | Symfony Validator                 |
| API           | REST con Serializer               |
| Migraciones   | Doctrine Migrations               |

## 📋 Requisitos Previos

- PHP 8.1 o superior
- Composer
- MySQL o PostgreSQL
- Git

## 🚀 Instalación

### 1. Clonar el repositorio

```bash
git clone <url-repositorio>
cd backend
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar variables de entorno

```bash
cp .env .env.local
```

Edita `.env.local` y configura:

- `DATABASE_URL`: Tu conexión a la base de datos
- `JWT_SECRET_KEY`: Clave secreta para JWT
- `JWT_PUBLIC_KEY`: Clave pública para JWT

### 4. Crear la base de datos

```bash
php bin/console doctrine:database:create
```

### 5. Ejecutar migraciones

```bash
php bin/console doctrine:migrations:migrate
```

### 6. Iniciar el servidor de desarrollo

```bash
symfony server:start
```

La API estará disponible en `http://localhost:8000`

## 📡 API Endpoints Principales

### Autenticación

| Método | Endpoint        | Descripción                       |
| ------ | --------------- | --------------------------------- |
| POST   | `/api/register` | Registrar nuevo usuario           |
| POST   | `/api/login`    | Autenticarse con email/contraseña |

### Usuarios

| Método | Endpoint          | Descripción        | Auth |
| ------ | ----------------- | ------------------ | ---- |
| GET    | `/api/users`      | Listar usuarios    | ✅   |
| GET    | `/api/users/{id}` | Obtener usuario    | ✅   |
| PUT    | `/api/users/{id}` | Actualizar usuario | ✅   |

### Proyectos

| Método | Endpoint             | Descripción         | Auth |
| ------ | -------------------- | ------------------- | ---- |
| GET    | `/api/projects`      | Listar proyectos    | ✅   |
| POST   | `/api/projects`      | Crear proyecto      | ✅   |
| GET    | `/api/projects/{id}` | Obtener proyecto    | ✅   |
| PUT    | `/api/projects/{id}` | Actualizar proyecto | ✅   |
| DELETE | `/api/projects/{id}` | Eliminar proyecto   | ✅   |

### Tareas

| Método | Endpoint          | Descripción      | Auth |
| ------ | ----------------- | ---------------- | ---- |
| GET    | `/api/tasks`      | Listar tareas    | ✅   |
| POST   | `/api/tasks`      | Crear tarea      | ✅   |
| GET    | `/api/tasks/{id}` | Obtener tarea    | ✅   |
| PUT    | `/api/tasks/{id}` | Actualizar tarea | ✅   |
| DELETE | `/api/tasks/{id}` | Eliminar tarea   | ✅   |

## 🔐 Autenticación

La API utiliza **JWT (JSON Web Tokens)** para la autenticación.

### Flujo de autenticación

1. **Registro**: `POST /api/register`

```json
{
  "email": "user@example.com",
  "fullName": "John Doe",
  "position": "Developer",
  "password": "securepassword"
}
```

2. **Login**: `POST /api/login`

```json
{
  "email": "user@example.com",
  "password": "securepassword"
}
```

3. **Usar token**: Incluir en header `Authorization`

```text
Authorization: Bearer <tu-token-jwt>
```

## 📁 Estructura del Proyecto

```text
src/
├── Controller/Api/          # Controladores REST
│   ├── AuthController.php
│   ├── ProjectController.php
│   ├── TaskController.php
│   └── UserController.php
├── Entity/                  # Modelos de datos
│   ├── User.php
│   ├── Project.php
│   └── Task.php
├── Enum/                    # Enumeraciones
│   └── TaskStatus.php       # Estados: Pendiente, En progreso, Completada
├── Repository/              # Repositorios Doctrine
│   ├── UserRepository.php
│   ├── ProjectRepository.php
│   └── TaskRepository.php
└── EventSubscriber/         # Suscriptores de eventos
    └── ExceptionSubscriber.php

config/
├── packages/                # Configuración de bundles
│   ├── security.yaml
│   ├── doctrine.yaml
│   └── ...
└── routes.yaml              # Rutas de la aplicación

templates/                   # Vistas Twig (si aplica)
migrations/                  # Migraciones de base de datos
```

## ✅ Validaciones

Todas las entidades incluyen validaciones rigurosas:

- **Usuarios**: Email único, nombre 4-50 caracteres, contraseña segura
- **Proyectos**: Nombre 4-50 caracteres, descripción 15-500 caracteres, fechas consistentes
- **Tareas**: Título 4-50 caracteres, descripción 15-500 caracteres, estado válido

## 📝 Convenciones de Código

- PSR-12 para estilo de código
- Namespace completo según estructura de carpetas
- Attributes de Symfony para rutas y validaciones
- Grupos de serialización para respuestas JSON optimizadas
