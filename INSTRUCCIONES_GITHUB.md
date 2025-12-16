# 📤 Instrucciones para Subir a GitHub

## ✅ ¡Repositorio Git Inicializado!

Tu proyecto ya está listo para ser subido a GitHub. Aquí están los pasos:

---

## 🚀 Opción 1: Crear Repositorio Nuevo en GitHub

### Paso 1: Crear repositorio en GitHub.com

1. Ve a https://github.com/new
2. **Repository name**: `cafeteria-espressarte` (o el nombre que prefieras)
3. **Description**: `Sistema completo de gestión para cafetería con POS, mesas, cocina y reportes`
4. **Visibilidad**:
   - ✅ **Public** (recomendado para portafolio)
   - 🔒 **Private** (si quieres que sea privado)
5. ⚠️ **NO marques** "Initialize this repository with a README" (ya tenemos uno)
6. Click en **"Create repository"**

### Paso 2: Conectar y subir el proyecto

Ejecuta estos comandos en tu terminal:

```bash
cd c:\xampp\htdocs\cafeteria

# Agregar el repositorio remoto (REEMPLAZA "TU_USUARIO" con tu usuario de GitHub)
git remote add origin https://github.com/TU_USUARIO/cafeteria-espressarte.git

# Verificar que se agregó correctamente
git remote -v

# Subir el proyecto a GitHub
git push -u origin master
```

**Ejemplo:**
```bash
# Si tu usuario es "juanperez"
git remote add origin https://github.com/juanperez/cafeteria-espressarte.git
git push -u origin master
```

### Paso 3: Autenticación

GitHub te pedirá autenticación:

**Opción A - Personal Access Token (Recomendado):**
1. Ve a GitHub.com → Settings → Developer settings → Personal access tokens → Tokens (classic)
2. Click "Generate new token (classic)"
3. Nombre: "XAMPP Projects"
4. Permisos: ✅ repo (todos)
5. Generate token y COPIA el token
6. Usa el token como contraseña cuando git te lo pida

**Opción B - GitHub Desktop:**
- Descarga GitHub Desktop: https://desktop.github.com/
- Publica el repositorio desde la app

---

## 🔄 Opción 2: Subir a Repositorio Existente

Si ya tienes un repositorio en GitHub:

```bash
cd c:\xampp\htdocs\cafeteria

# Agregar el repositorio remoto
git remote add origin https://github.com/TU_USUARIO/TU_REPOSITORIO.git

# Subir
git push -u origin master
```

---

## 📊 Estado Actual del Proyecto

```
✅ Repositorio inicializado
✅ 105 archivos listos para subir
✅ 16,632+ líneas de código
✅ Primer commit realizado
✅ README.md completo
✅ .gitignore configurado
✅ Base de datos documentada
```

### Archivos incluidos:

- ✅ Todo el código PHP
- ✅ Scripts SQL (schema.sql, datos_ejemplo.sql, etc.)
- ✅ Assets (CSS, JS)
- ✅ Documentación (README.md)
- ✅ Configuraciones
- ❌ Archivos sensibles (excluidos por .gitignore)

---

## 🎯 Después de Subir a GitHub

### 1. Verificar que se subió correctamente
```bash
# Ver el repositorio remoto
git remote -v

# Ver el último commit
git log --oneline -1
```

### 2. Visitar tu repositorio
Ve a: `https://github.com/TU_USUARIO/cafeteria-espressarte`

### 3. Agregar badges (opcional)
Edita el README.md en GitHub para actualizar los badges con tu información.

### 4. Configurar GitHub Pages (opcional)
Para la landing page pública:
1. Ve a Settings → Pages
2. Source: Deploy from a branch
3. Branch: master → /root
4. Save

---

## 📝 Comandos Git Útiles

### Ver estado
```bash
git status
```

### Ver historial de commits
```bash
git log --oneline
```

### Hacer más commits después
```bash
# Después de hacer cambios
git add .
git commit -m "Descripción de los cambios"
git push
```

### Crear nueva rama para desarrollo
```bash
git checkout -b desarrollo
git push -u origin desarrollo
```

---

## 🔐 Seguridad

### Archivos que NO se subirán (protegidos por .gitignore):

- ❌ `conexion.php` - Credenciales de BD
- ❌ `app/config/database.php` - Configuración sensible
- ❌ `.env` - Variables de entorno
- ❌ Archivos de sesión
- ❌ Logs
- ❌ Uploads de usuarios

### ⚠️ IMPORTANTE:
Antes de subir, verifica que no haya credenciales en el código:
```bash
# Buscar posibles credenciales
git grep -i "password"
git grep -i "secret"
```

---

## 🆘 Solución de Problemas

### Error: "remote origin already exists"
```bash
git remote remove origin
git remote add origin URL_DE_TU_REPO
```

### Error: "failed to push some refs"
```bash
# Si el repo remoto tiene commits
git pull origin master --rebase
git push -u origin master
```

### Error de autenticación
- Asegúrate de usar Personal Access Token (no tu contraseña de GitHub)
- O usa GitHub Desktop

### Cambiar URL del remoto
```bash
git remote set-url origin NUEVA_URL
```

---

## 📞 Enlaces Útiles

- **Documentación Git**: https://git-scm.com/doc
- **GitHub Docs**: https://docs.github.com
- **Personal Access Tokens**: https://github.com/settings/tokens
- **GitHub Desktop**: https://desktop.github.com/

---

## 🎉 ¡Listo!

Una vez subido, tu repositorio estará en:
**https://github.com/TU_USUARIO/cafeteria-espressarte**

Comparte el link en tu CV, LinkedIn o con quien quieras. 🚀

---

**Fecha de creación:** Diciembre 2025
**Proyecto:** Sistema de Gestión Cafetería Espressarte
**Versión:** 1.0.0
