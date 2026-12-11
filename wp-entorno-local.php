<?php
/**
 * Plugin Name:       Entorno Local
 * Plugin URI:        https://github.com/AlexWebpuro/wp-entorno-local
 * Description:       Cambia el esquema de color del administrador y muestra un aviso en la barra superior cuando el sitio no está en producción, para no confundir la copia local con el sitio real.
 * Version:           1.1.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            Alex Monroy
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-entorno-local
 * Network:           true
 *
 * @package WP_Entorno_Local
 */

defined( 'ABSPATH' ) || exit;

/**
 * Devuelve el entorno detectado: 'local', 'development', 'staging' o 'production'.
 *
 * Orden de prioridad:
 * 1. Constante ENTORNO_LOCAL_TIPO (para forzarlo desde wp-config.php).
 * 2. WP_ENVIRONMENT_TYPE (wp_get_environment_type()) si no es 'production'.
 * 3. El dominio: .test, .local, .localhost, localhost o una IP privada => 'local'.
 *
 * El punto 3 es una red de seguridad: si traes la base de datos de producción
 * y olvidas definir WP_ENVIRONMENT_TYPE, el dominio local igual lo delata.
 */
function wpel_entorno() {
	static $entorno = null;
	if ( null !== $entorno ) {
		return $entorno;
	}

	if ( defined( 'ENTORNO_LOCAL_TIPO' ) && ENTORNO_LOCAL_TIPO ) {
		$entorno = (string) ENTORNO_LOCAL_TIPO;
	} elseif ( 'production' !== wp_get_environment_type() ) {
		$entorno = wp_get_environment_type();
	} else {
		$host    = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$entorno = wpel_host_es_local( $host ) ? 'local' : 'production';
	}

	/**
	 * Permite cambiar el entorno detectado.
	 *
	 * @param string $entorno Entorno detectado.
	 */
	$entorno = apply_filters( 'wpel_entorno', $entorno );
	return $entorno;
}

/**
 * ¿El dominio parece de una máquina local?
 *
 * @param string $host Dominio sin puerto.
 */
function wpel_host_es_local( $host ) {
	if ( '' === $host || 'localhost' === $host ) {
		return true;
	}
	if ( preg_match( '/\.(test|local|localhost|lan|internal)$/', $host ) ) {
		return true;
	}
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}
	return false;
}

/**
 * Configuración por entorno: esquema de color del perfil y color del aviso.
 * Esquemas incluidos en WordPress: fresh, light, modern, blue, midnight,
 * sunrise, ectoplasm, ocean, coffee.
 */
function wpel_config() {
	$config = array(
		'local'       => array(
			'esquema'  => 'ectoplasm',
			'etiqueta' => 'LOCAL',
			'color'    => '#2e7d32',
		),
		'development' => array(
			'esquema'  => 'ectoplasm',
			'etiqueta' => 'DESARROLLO',
			'color'    => '#2e7d32',
		),
		'staging'     => array(
			'esquema'  => 'sunrise',
			'etiqueta' => 'STAGING',
			'color'    => '#e65100',
		),
	);

	/**
	 * Permite cambiar esquemas, etiquetas y colores.
	 *
	 * @param array $config Configuración indexada por entorno.
	 */
	$config  = apply_filters( 'wpel_config', $config );
	$entorno = wpel_entorno();

	return isset( $config[ $entorno ] ) ? $config[ $entorno ] : null;
}

/*
 * En producción el plugin no hace nada: se puede instalar en ambos sitios
 * sin riesgo y así se sincroniza junto con el resto de plugins.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! wpel_config() ) {
			return;
		}

		// Fuerza el esquema de color sin tocar lo que el usuario guardó en su perfil.
		add_filter( 'get_user_option_admin_color', 'wpel_esquema_color', 99 );

		add_action( 'admin_bar_menu', 'wpel_aviso_barra', 0 );
		add_action( 'wp_head', 'wpel_estilos' );
		add_action( 'admin_head', 'wpel_estilos' );
		add_action( 'admin_notices', 'wpel_nota_perfil' );
		add_filter( 'admin_title', 'wpel_titulo_pestana' );
		add_filter( 'document_title_parts', 'wpel_titulo_pestana_front' );
	}
);

/** Esquema de color forzado. */
function wpel_esquema_color() {
	$config = wpel_config();
	return $config['esquema'];
}

/**
 * Añade "LOCAL" a la izquierda de la barra superior (admin y front).
 *
 * @param WP_Admin_Bar $barra Barra de administración.
 */
function wpel_aviso_barra( $barra ) {
	$config = wpel_config();
	$barra->add_node(
		array(
			'id'    => 'wpel-entorno',
			'title' => esc_html( $config['etiqueta'] ),
			'meta'  => array(
				/* translators: %s: nombre del entorno. */
				'title' => sprintf( __( 'Estás en el entorno: %s', 'wp-entorno-local' ), wpel_entorno() ),
			),
		)
	);
}

/** Estilos del aviso. */
function wpel_estilos() {
	if ( ! is_admin_bar_showing() ) {
		return;
	}
	$config = wpel_config();
	$color  = sanitize_hex_color( $config['color'] );
	?>
	<style id="wpel-estilos">
		#wpadminbar #wp-admin-bar-wpel-entorno > .ab-item {
			background: <?php echo esc_html( $color ); ?>;
			color: #fff;
			font-weight: 700;
			letter-spacing: .05em;
		}
		#wpadminbar { border-bottom: 3px solid <?php echo esc_html( $color ); ?>; box-sizing: content-box; }
	</style>
	<?php
}

/** Antepone la etiqueta al título de la pestaña del navegador en el admin. */
function wpel_titulo_pestana( $titulo ) {
	$config = wpel_config();
	return '[' . $config['etiqueta'] . '] ' . $titulo;
}

/**
 * Antepone la etiqueta al título en el front, sólo para usuarios conectados.
 *
 * @param array $partes Partes del título.
 */
function wpel_titulo_pestana_front( $partes ) {
	if ( is_user_logged_in() && isset( $partes['title'] ) ) {
		$config          = wpel_config();
		$partes['title'] = '[' . $config['etiqueta'] . '] ' . $partes['title'];
	}
	return $partes;
}

/** Explica en la pantalla de perfil por qué el esquema de color no cambia. */
function wpel_nota_perfil() {
	$pantalla = get_current_screen();
	if ( ! $pantalla || ! in_array( $pantalla->id, array( 'profile', 'user-edit', 'profile-network', 'user-edit-network' ), true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: nombre del entorno. */
				__( 'Entorno Local: el esquema de color está forzado porque este sitio está en «%s». Tu elección guardada se usa en producción.', 'wp-entorno-local' ),
				wpel_entorno()
			)
		)
	);
}

/*
 * Avatares en la copia local.
 *
 * Al traer la base de datos de producción, el search-replace del dominio
 * (ejemplo.com → ejemplo.test) también cambia los correos de los usuarios
 * (yo@ejemplo.com → yo@ejemplo.test). Gravatar no conoce esos correos y en
 * local sale la silueta gris. Fuera de producción, los avatares se piden con
 * el correo de producción: el dominio local cambia a .com.
 */
add_filter( 'pre_get_avatar_data', 'wpel_avatar_correo_produccion', 10, 2 );

/**
 * Pide el avatar con el correo de producción si el del usuario es de un dominio local.
 *
 * @param array $args        Argumentos del avatar.
 * @param mixed $id_or_email ID de usuario, correo, WP_User, WP_Post o WP_Comment.
 * @return array
 */
function wpel_avatar_correo_produccion( $args, $id_or_email ) {
	static $en_curso = false;
	if ( $en_curso || isset( $args['url'] ) || 'production' === wpel_entorno() ) {
		return $args;
	}

	$correo = '';
	if ( is_numeric( $id_or_email ) ) {
		$usuario = get_userdata( (int) $id_or_email );
		$correo  = $usuario ? $usuario->user_email : '';
	} elseif ( is_string( $id_or_email ) ) {
		$correo = $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$correo = $id_or_email->user_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$usuario = get_userdata( (int) $id_or_email->post_author );
		$correo  = $usuario ? $usuario->user_email : '';
	} elseif ( $id_or_email instanceof WP_Comment ) {
		$correo = $id_or_email->comment_author_email;
	}

	$correo = strtolower( trim( (string) $correo ) );
	$partes = explode( '@', $correo );
	if ( 2 !== count( $partes ) || ! wpel_host_es_local( $partes[1] ) ) {
		return $args;
	}

	$dominio = preg_replace( '/\.[a-z]+$/', '.com', $partes[1] );
	/**
	 * Permite cambiar el correo con el que se pide el avatar en local.
	 *
	 * @param string $correo_produccion Correo con el dominio .com.
	 * @param string $correo            Correo local del usuario.
	 */
	$nuevo = apply_filters( 'wpel_correo_avatar', $partes[0] . '@' . $dominio, $correo );
	if ( ! $nuevo || $nuevo === $correo ) {
		return $args;
	}

	$en_curso = true;
	$datos    = get_avatar_data( $nuevo, $args );
	$en_curso = false;
	return $datos;
}
