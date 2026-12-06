<?php if ( ! defined( 'ABSPATH' ) ) { exit; } $pwnd_sid = 's-' . wp_unique_id(); ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $pwnd_sid ); ?>">C:\&gt; grep</label>
	<input type="search" id="<?php echo esc_attr( $pwnd_sid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="ransomware, cafe, senha123...">
	<button type="submit">Buscar</button>
</form>
