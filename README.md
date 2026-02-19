# 🎓 Portal Académico — Universidad GTU

## Estructura de archivos

```
universidad_gtu/
├── index.html          ← Frontend principal (lo que abre el usuario)
├── config/
│   └── db.php          ← Configuración de conexión a MySQL
└── api/
    ├── auth.php         ← Login, logout, verificación de sesión
    └── cursos.php       ← Cursos, calificaciones, alumnos
```

## ⚙️ Requisitos

- **PHP 7.4+** con extensión PDO y PDO_MySQL
- **MySQL** corriendo en localhost:3306
- **Apache o Nginx** (XAMPP / WAMP / Laragon funcionan perfecto)
- Base de datos: `universidad_gtu`

## 🚀 Instalación

1. **Copia la carpeta** `universidad_gtu/` a la raíz de tu servidor web:
   - XAMPP: `C:/xampp/htdocs/universidad_gtu/`
   - Laragon: `C:/laragon/www/universidad_gtu/`

2. **Verifica** que `config/db.php` tenga tus credenciales:
   ```php
   $host = 'localhost';
   $port = '3306';
   $db   = 'universidad_gtu';
   $user = 'root';
   $pass = '123456789';
   ```

3. **Abre en el navegador:**
   ```
   http://localhost/universidad_gtu/
   ```

## 🔐 Cómo iniciar sesión

El sistema detecta automáticamente si el usuario es **alumno** o **profesor**
basándose en el campo `persona.tipo`.

| Campo | Valor aceptado |
|-------|---------------|
| Correo electrónico | `correo@dominio.com` |
| ID Persona | Número de matrícula/empleado en `persona.id_persona` |

> ⚠️ El sistema **no usa contraseña** por ahora — autentica por email o ID.
> Para agregar contraseña, añade un campo `password` a la tabla `persona` y
> actualiza el archivo `api/auth.php`.

## ✅ Funcionalidades

### Alumno
- Ver todos sus cursos inscritos en tarjetas
- Ver calificaciones por curso con promedio
- Ver actividades pendientes y entregadas
- Cerrar sesión e iniciar con otro usuario

### Profesor
- Ver todos sus cursos asignados con contador de alumnos
- Ver lista de alumnos por curso
- Agregar, editar y eliminar calificaciones
- Ver promedio actualizado de cada alumno
- Cerrar sesión e iniciar con otro usuario

## 💡 Nota sobre actividades

La tabla `evaluacion` guarda calificaciones formales. Las **actividades** mostradas
en el panel del alumno son de ejemplo. Si tu BD tiene una tabla de tareas/actividades,
avísame y actualizo el sistema para leerlas de ahí.
