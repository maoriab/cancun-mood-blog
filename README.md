# Cancún Mood · Blog (panel + API)

Panel para escribir las notas de **cancunmood.com** y API con llave para que el sitio las lea.
Mismo esquema que el BWE blog: el sitio público no guarda notas, se las pide a este proyecto.

## Cómo prenderlo en local

1. En el **XAMPP Control Panel**, dale **Start** a **MySQL**.
2. En una terminal, dentro de esta carpeta:

   ```
   php artisan serve --port=8002
   ```

3. Abre:
   - Panel: http://localhost:8002 (te manda a `/admin`) (el usuario y la contraseña están en el `.env`, en `ADMIN_EMAIL` y `ADMIN_PASSWORD`)

## Si lo instalas desde cero (otra compu)

```
composer install
copy .env.example .env
php artisan key:generate
```

Llena en el `.env` la `API_KEY` y la `ADMIN_PASSWORD`, crea la base `cancunmood_blog` en phpMyAdmin y luego:

```
php artisan migrate --seed
php artisan notas:importar
```

`migrate --seed` crea el primer usuario (con `ADMIN_EMAIL` y `ADMIN_PASSWORD` del `.env`) y las secciones.
`notas:importar` carga las notas que ya estaban publicadas en cancunmood.com y descarga sus imágenes a `public/storage`.
Si una nota ya existe la deja igual; con `--actualizar` la sobrescribe.

## Usuarios

Se crean, se editan y se borran en el panel, en **Usuarios**. Ahí también se cambia la contraseña de cualquiera.
Esa sección solo la ven los **administradores** (casilla *Administrador*); los demás usuarios solo escriben y editan notas.
El usuario que crea `db:seed` siempre es administrador, y nadie puede quitarse el permiso a sí mismo.
No hay registro público ni "olvidé mi contraseña" (el correo no está configurado).
Si el único usuario olvida su contraseña: cambia `ADMIN_PASSWORD` en el `.env` y corre `php artisan config:clear` y `php artisan db:seed`.

## La API

Todas las peticiones llevan el header `X-API-KEY` con el valor de `API_KEY` del `.env`. Sin él responde 401.

| Ruta | Qué regresa |
| --- | --- |
| `GET /api/posts` | Notas publicadas, de la más nueva a la más vieja. Filtros: `category=ciudad`, `featured=1`, `q=texto`, `per_page=12`, `page=2` |
| `GET /api/posts/{slug}` | Una nota completa (contenido HTML, SEO) y 3 relacionadas |
| `GET /api/categories` | Las secciones y cuántas notas publicadas tiene cada una |

Solo salen las notas en estado **Publicar** cuya fecha ya llegó. Los borradores, las programadas y las de la papelera no salen.

En el panel, la pestaña **API** tiene ejemplos listos para copiar.

## Qué hay en el panel

- **Notas**: crear, editar, buscar, vista previa (con el diseño de Cancún Mood, también para borradores), mandar a la papelera.
- **Historia de portada**: solo una a la vez; marcar otra quita la anterior.
- **Programar**: estado *Publicar* con fecha futura y sale sola ese día.
- **Imágenes**: la portada se guarda en `public/storage/posts/{slug}/` y las del editor en `public/storage/editor/`.
- **Secciones**: Ciudad, Seguridad, Food, Agenda, Cultura, Noche, Playa + bienestar, Coberturas (se pueden editar).
- **Papelera**: restaurar o borrar para siempre.
- **Usuarios**: quién puede entrar al panel.

El editor es TinyMCE con licencia GPL desde jsDelivr: no necesita API key ni registrar dominios.
