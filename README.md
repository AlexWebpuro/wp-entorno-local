# Entorno Local

Plugin de WordPress para que no confundas la copia local con el sitio en producción.

Cuando el sitio **no** está en producción:

- Fuerza un esquema de color del administrador (verde «Ectoplasm» en local y desarrollo, naranja «Sunrise» en staging), sin cambiar lo que cada usuario guardó en su perfil.
- Muestra una etiqueta **LOCAL** con color en la barra superior, en el admin y en el front.
- Antepone `[LOCAL]` al título de la pestaña del navegador.
- Muestra los avatares de Gravatar aunque el search-replace del dominio haya cambiado los correos (`yo@ejemplo.com` → `yo@ejemplo.test`): los pide con el correo `.com`. Se puede cambiar con el filtro `wpel_correo_avatar`.

La pantalla **Herramientas → Tipo de entorno** (Tools) muestra el entorno detectado, por qué se detectó y la lista de lo que hace el plugin.

En producción no cambia nada (solo queda esa pantalla), así que puedes instalarlo en ambos sitios y sincronizarlo con el resto de plugins.

## Instalación

Copia la carpeta en `wp-content/plugins/` (o crea un enlace simbólico a este repositorio) y actívalo. En un multisitio, actívalo en toda la red.

## Cómo detecta el entorno

1. La constante `ENTORNO_LOCAL_TIPO`, si existe.
2. `WP_ENVIRONMENT_TYPE` (`wp_get_environment_type()`), si es distinto de `production`.
3. El dominio: `localhost`, una IP privada o los terminados en `.test`, `.local`, `.localhost`, `.lan` o `.internal` se consideran `local`.

Un staging con dominio normal (`staging.cliente.com`) no se reconoce solo: necesita la constante. Lo recomendado es definirla en el `wp-config.php` de cada copia, que no se sincroniza con producción (`local`, `development` o `staging`):

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

## Personalización

```php
add_filter( 'wpel_config', function ( $config ) {
	$config['local']['esquema'] = 'midnight';
	$config['local']['color']   = '#c62828';
	return $config;
} );
```

Esquemas disponibles en WordPress: `fresh`, `light`, `modern`, `blue`, `midnight`, `sunrise`, `ectoplasm`, `ocean`, `coffee`.

El filtro `wpel_entorno` permite cambiar el entorno detectado.

## Licencia

GPL-2.0-or-later
