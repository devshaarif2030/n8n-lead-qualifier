/**
 * DevShaarif Store v1.6
 * Products post type, /store/ page, single product page, feedback form, Product schema.
 * Header and footer come from the Elementor Theme Builder templates.
 *
 * List fields: one item per line. Use " | " between parts where the label says so.
 */

function ds_st_fields() {
	return array(
		'p_price'      => array( 'Price in USD, numbers only, e.g. 29', 'text' ),
		'p_pitch'      => array( 'One line under the price', 'text' ),
		'p_buy_url'    => array( 'Gumroad product link (empty = checkout coming soon)', 'url' ),
		'p_demo_url'   => array( 'Live preview URL', 'url' ),
		'p_video'      => array( 'Demo video URL (MP4)', 'url' ),
		'p_video_cap'  => array( 'Video caption', 'text' ),
		'p_gallery'    => array( 'Gallery image IDs, comma separated (first = main image)', 'text' ),
		'p_checks'     => array( 'Feature checks under the pitch, one per line', 'list' ),
		'p_trust'      => array( 'Trust lines under the buttons, one per line', 'list' ),
		'p_steps'      => array( 'Get it running: Title | text | command (command optional)', 'list' ),
		'p_does_title' => array( 'What it does: heading', 'text' ),
		'p_does'       => array( 'What it does: Label | text', 'list' ),
		'p_specs'      => array( 'Spec table: Label | value', 'list' ),
		'p_zip'        => array( 'What is in the zip, one per line', 'list' ),
		'p_faq'        => array( 'FAQ: Question | answer', 'list' ),
		'p_code_file'  => array( 'Code peek: file name', 'text' ),
		'p_code'       => array( 'Code peek: a short snippet (about 30 lines)', 'code' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'ds_product', array(
		'labels'        => array(
			'name'          => 'Products',
			'singular_name' => 'Product',
			'add_new_item'  => 'Add New Product',
			'edit_item'     => 'Edit Product',
			'new_item'      => 'New Product',
			'view_item'     => 'View Product',
			'all_items'     => 'All Products',
			'search_items'  => 'Search Products',
			'not_found'     => 'No products found',
			'menu_name'     => 'Store',
		),
		'public'        => true,
		'has_archive'   => 'store',
		'rewrite'       => array( 'slug' => 'store', 'with_front' => false ),
		'menu_icon'     => 'dashicons-cart',
		'menu_position' => 6,
		'show_in_rest'  => true,
		'supports'      => array( 'title', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'page-attributes' ),
	) );

	register_taxonomy( 'ds_product_type', 'ds_product', array(
		'labels'            => array( 'name' => 'Product Types', 'singular_name' => 'Product Type', 'menu_name' => 'Product Types' ),
		'public'            => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'store-type', 'with_front' => false ),
	) );

	foreach ( ds_st_fields() as $key => $f ) {
		register_post_meta( 'ds_product', $key, array(
			'show_in_rest'      => true,
			'single'            => true,
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => function ( $v ) use ( $f ) { return ds_st_clean( $v, $f[1] ); },
			'auth_callback'     => function () { return current_user_can( 'edit_posts' ); },
		) );
	}

	if ( get_option( 'ds_st_flushed' ) !== 'v1' ) {
		flush_rewrite_rules( false );
		update_option( 'ds_st_flushed', 'v1' );
	}
} );

function ds_st_clean( $v, $type ) {
	if ( 'url' === $type ) return esc_url_raw( $v );
	if ( 'list' === $type ) return sanitize_textarea_field( $v );
	if ( 'code' === $type ) return wp_check_invalid_utf8( (string) $v ); // stored as text, always escaped on output
	return sanitize_text_field( $v );
}

/* ---------- Fields box in the editor ---------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ds_st_meta', 'Product Details', function ( $post ) {
		wp_nonce_field( 'ds_st_save', 'ds_st_nonce' );
		echo '<table class="form-table" role="presentation">';
		foreach ( ds_st_fields() as $key => $f ) {
			$val = get_post_meta( $post->ID, $key, true );
			if ( 'list' === $f[1] || 'code' === $f[1] ) {
				printf(
					'<tr><th><label for="%1$s">%2$s</label></th><td><textarea id="%1$s" name="%1$s" rows="%4$d" class="large-text"%5$s>%3$s</textarea></td></tr>',
					esc_attr( $key ), esc_html( $f[0] ), esc_textarea( $val ), ( 'code' === $f[1] ? 14 : 6 ), ( 'code' === $f[1] ? ' style="font-family:monospace"' : '' )
				);
			} else {
				printf(
					'<tr><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%1$s" value="%4$s" class="large-text"></td></tr>',
					esc_attr( $key ), esc_html( $f[0] ), ( 'url' === $f[1] ? 'url' : 'text' ), esc_attr( $val )
				);
			}
		}
		echo '</table><p class="description">Summary = the Excerpt. Card image on the store page = the Featured image. Empty fields are hidden on the page.</p>';
	}, 'ds_product', 'normal', 'high' );
} );

add_action( 'save_post_ds_product', function ( $post_id ) {
	if ( ! isset( $_POST['ds_st_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ds_st_nonce'] ) ), 'ds_st_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	foreach ( ds_st_fields() as $key => $f ) {
		if ( ! isset( $_POST[ $key ] ) ) continue;
		update_post_meta( $post_id, $key, ds_st_clean( wp_unslash( $_POST[ $key ] ), $f[1] ) );
	}
} );

/* ---------- Helpers ---------- */
function ds_st_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) $out[] = $line;
	}
	return $out;
}

function ds_st_parts( $line, $n ) {
	$p = array_map( 'trim', explode( ' | ', $line, $n ) );
	return array_pad( $p, $n, '' );
}

function ds_st_price( $v ) {
	$v = (float) $v;
	if ( $v <= 0 ) return '';
	return '$' . ( floor( $v ) == $v ? number_format( $v, 0 ) : number_format( $v, 2 ) );
}

// `code` in backticks becomes <code>
function ds_st_inline( $text ) {
	return preg_replace( '/`([^`]+)`/', '<code>$1</code>', esc_html( $text ) );
}

function ds_st_data( $id ) {
	$m = array();
	foreach ( array_keys( ds_st_fields() ) as $k ) $m[ $k ] = (string) get_post_meta( $id, $k, true );
	$gallery = array();
	foreach ( array_filter( array_map( 'absint', explode( ',', $m['p_gallery'] ) ) ) as $att ) {
		$src = wp_get_attachment_image_src( $att, 'full' );
		if ( ! $src ) continue;
		$gallery[] = array(
			'src' => $src[0],
			'w'   => $src[1],
			'h'   => $src[2],
			'alt' => (string) get_post_meta( $att, '_wp_attachment_image_alt', true ),
		);
	}
	$m['gallery'] = $gallery;
	$m['title']   = get_the_title( $id );
	$m['excerpt'] = has_excerpt( $id ) ? get_the_excerpt( $id ) : '';
	$m['url']     = get_permalink( $id );
	$m['id']      = $id;
	return $m;
}

/* ---------- Styles (only on store pages) ---------- */
function ds_st_is_view() {
	return is_singular( 'ds_product' ) || is_post_type_archive( 'ds_product' ) || is_tax( 'ds_product_type' );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! ds_st_is_view() ) return;
	wp_enqueue_style( 'ds-st-fonts', 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Montserrat:wght@400;500;600&display=swap', array(), null );
	if ( is_singular( 'ds_product' ) && get_post_meta( get_queried_object_id(), 'p_buy_url', true ) ) {
		wp_enqueue_script( 'gumroad-overlay', 'https://gumroad.com/js/gumroad.js', array(), null, true );
	}
} );

add_filter( 'body_class', function ( $c ) {
	if ( ds_st_is_view() ) $c[] = 'dsst-page';
	return $c;
} );

function ds_st_css() {
	?>
<style id="ds-st-css">
body.dsst-page{background:#0A0A0A;margin:0;overflow-x:clip}
html:has(body.dsst-page){overflow-x:clip}
.dsst{--g1:#EDEDEF;--g2:#B3B3B3;--g3:#A1A1A6;--line:rgba(255,255,255,.1);--card:rgba(255,255,255,.035);background:#0A0A0A;color:#fff;font:16px/1.65 Montserrat,system-ui,sans-serif;overflow-x:clip}
.dsst *{box-sizing:border-box;min-width:0}
.dsst h1,.dsst h2,.dsst h3,.dsst-btn,.dsst-chip,.dsst-k{font-family:Manrope,system-ui,sans-serif}
.dsst a{color:inherit}
.dsst p{margin:0 0 14px}
.dsst code{font:13.5px ui-monospace,SFMono-Regular,Menlo,monospace;background:rgba(255,255,255,.07);border-radius:6px;padding:1px 6px;color:#e6e6ea}
.dsst-wrap{max-width:1180px;margin:0 auto}
.dsst-band{padding:clamp(48px,6vw,90px) max(5vw,18px)}
.dsst-muted{color:#BFBEC2}
.dsst h1{font-size:clamp(32px,4vw,46px);font-weight:600;line-height:1.1;margin:0;letter-spacing:-.01em;color:#fff}
.dsst h2{font-size:clamp(24px,2.8vw,32px);font-weight:500;line-height:1.25;margin:0 0 26px;color:inherit;text-wrap:balance}
.dsst h3{font-size:19px;font-weight:600;margin:0 0 8px;line-height:1.35;color:inherit}
.dsst-k{display:block;font-size:12px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--g3);margin-bottom:16px}
.dsst-btn{display:flex;align-items:center;justify-content:center;gap:8px;min-height:50px;padding:0 24px;border-radius:999px;border:1px solid rgba(255,255,255,.8);font-weight:600;font-size:16px;text-decoration:none!important;color:#fff!important;background:transparent;transition:.25s;cursor:pointer;width:100%}
.dsst-btn:hover,.dsst-btn:focus-visible{background:#fff;color:#0A0A0A!important;outline:none}
.dsst-btn.is-solid{background:#fff;color:#0A0A0A!important}
.dsst-btn.is-solid:hover{background:#dcdcdf}
.dsst-btn.is-off{opacity:.55;pointer-events:none}
.dsst-btn svg{width:16px;height:16px}
.dsst-btn.is-sm{min-height:42px;font-size:14.5px}
.dsst-crumb{font-size:14px;color:var(--g3);margin-bottom:22px}
.dsst-crumb a{color:var(--g2);text-decoration:none}
.dsst-crumb a:hover{color:#fff}
.dsst-chip{display:inline-flex;align-items:center;padding:6px 14px;border-radius:999px;border:1px solid var(--line);background:var(--card);font-size:13.5px;font-weight:500;color:var(--g1);text-decoration:none!important}
.dsst-hero{background:radial-gradient(at 30% 0%,#0F1D26 0%,#0A0A0A 55%);padding-top:clamp(64px,5.5vw,80px)}
/* top grid */
.dsst-top{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(0,1fr);grid-template-rows:auto 1fr;grid-template-areas:"gal box" "run box";gap:28px 40px;align-items:start}
.dsst-galw{grid-area:gal}.dsst-box{grid-area:box}.dsst-top .dsst-run{grid-area:run;margin-top:0}
.dsst-box{position:sticky;top:96px;border:1px solid var(--line);border-radius:24px;background:linear-gradient(180deg,rgba(255,255,255,.05),rgba(255,255,255,.015));padding:28px}
.dsst-price{font:600 30px Manrope,sans-serif;margin:10px 0 6px}
.dsst-pitch{color:var(--g2);font-size:16px}
.dsst-checks{list-style:none;margin:16px 0 22px;padding:0}
.dsst-checks li{position:relative;padding:5px 0 5px 28px;font-size:15px;color:var(--g1)}
.dsst-checks li::before{content:"";position:absolute;left:2px;top:11px;width:13px;height:7px;border-left:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(-45deg)}
.dsst-stack{display:grid;gap:10px}
.dsst-row2{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.dsst-trust{list-style:none;margin:18px 0 0;padding:16px 0 0;border-top:1px solid var(--line)}
.dsst-trust li{font-size:13.5px;color:var(--g2);padding:3px 0 3px 22px;position:relative}
.dsst-trust li::before{content:"";position:absolute;left:4px;top:11px;width:6px;height:6px;border-radius:50%;background:#fff;opacity:.7}
.dsst-soon{font-size:13px;color:var(--g3);text-align:center;margin:8px 0 0}
/* gallery */
.dsst-gal{border:1px solid var(--line);border-radius:24px;overflow:hidden;background:#111315}
.dsst-gal-main{position:relative;aspect-ratio:16/10;overflow:hidden;background:#111315}
.dsst-gal-main>img,.dsst-gal-main>video{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:contain;background:#111315}
.dsst-gal-main [hidden]{display:none!important}
.dsst-ctrl{display:flex;align-items:center;gap:14px;padding:12px 14px;border-top:1px solid var(--line)}
.dsst .dsst-nav,.dsst .dsst-nav:focus{flex:none;width:38px;height:38px;padding:0;border-radius:50%;border:1px solid rgba(255,255,255,.22);background:transparent;color:#fff;display:grid;place-items:center;cursor:pointer;transition:background .2s,color .2s,border-color .2s;box-shadow:none;outline:none}
.dsst .dsst-nav svg{width:16px;height:16px}
.dsst .dsst-nav:hover,.dsst .dsst-nav:focus-visible{background:#fff;color:#0A0A0A;border-color:#fff}
.dsst-prog{flex:1;height:3px;border-radius:3px;background:rgba(255,255,255,.12);overflow:hidden}
.dsst-prog i{display:block;height:100%;background:#fff;border-radius:3px;transition:width .45s cubic-bezier(.22,1,.36,1)}
.dsst-count{flex:none;font:600 13px Manrope,sans-serif;color:var(--g2);min-width:40px;text-align:center}
.dsst-count b{color:#fff;font-weight:700}
/* theme button reset (Hello theme paints buttons pink on hover and focus) */
.dsst button{text-transform:none;letter-spacing:normal;line-height:1.2}
.dsst .dsst-thumbs button:hover,.dsst .dsst-thumbs button:focus{background:#111315;color:inherit;outline:none}
.dsst .dsst-thumbs button:focus-visible{outline:2px solid #fff;outline-offset:2px}
.dsst .dsst-copy:focus,.dsst .dsst-copyall:focus{background:transparent;color:#fff}
.dsst .dsst-copy:hover,.dsst .dsst-copyall:hover{background:#fff;color:#0A0A0A}
.dsst button.dsst-btn:focus{background:transparent;color:#fff}
.dsst button.dsst-btn:hover{background:#fff;color:#0A0A0A}
.dsst .dsst-dlg button:hover,.dsst .dsst-dlg button:focus{background:#fff;color:#0A0A0A}
.dsst .dsst-fb .dsst-send:focus{background:#0A0A0A;color:#fff}
.dsst-thumbs{display:flex;gap:10px;margin-top:12px;overflow-x:auto;scrollbar-width:none;scroll-behavior:smooth;-webkit-mask-image:linear-gradient(90deg,#000 88%,transparent);mask-image:linear-gradient(90deg,#000 88%,transparent)}
.dsst-thumbs::-webkit-scrollbar{display:none}
.dsst-thumbs button{position:relative}
.dsst-thumbs button.is-video::after{content:"";position:absolute;left:50%;top:50%;width:0;height:0;margin:-7px 0 0 -4px;border-left:11px solid #fff;border-top:7px solid transparent;border-bottom:7px solid transparent;filter:drop-shadow(0 1px 3px rgba(0,0,0,.6))}
.dsst-thumbs button{flex:0 0 96px;aspect-ratio:16/10;border:1px solid var(--line);border-radius:10px;overflow:hidden;padding:0;background:#111315;cursor:pointer;opacity:.6;transition:.2s}
.dsst-thumbs button.is-on,.dsst-thumbs button:hover{opacity:1;border-color:rgba(255,255,255,.6)}
.dsst-thumbs img{display:block;width:100%;height:100%;object-fit:cover}
/* get it running */
.dsst-run{margin-top:28px;border:1px solid var(--line);border-radius:24px;padding:26px;background:var(--card)}
.dsst-run-h{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:6px}
.dsst-run-h .dsst-k{margin:0}
.dsst-copyall{font:600 13px Manrope,sans-serif;border:1px solid var(--line);background:transparent;color:#fff;border-radius:999px;padding:7px 14px;cursor:pointer}
.dsst-copyall:hover{background:#fff;color:#0A0A0A}
.dsst ol.dsst-steps{list-style:none;margin:0;padding:0;counter-reset:s}
.dsst-steps li{counter-increment:s;position:relative;padding:16px 0 14px 44px;border-top:1px solid var(--line)}
.dsst-steps li:first-child{border-top:0}
.dsst-steps li::before{content:counter(s);position:absolute;left:0;top:16px;width:28px;height:28px;border-radius:50%;border:1px solid rgba(255,255,255,.35);display:grid;place-items:center;font:600 12.5px Manrope,sans-serif;color:#fff}
.dsst-steps b{display:block;font:600 16px Manrope,sans-serif}
.dsst-steps p{color:var(--g2);font-size:14.5px;margin:2px 0 0}
.dsst-cmd{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:10px;background:#0f1113;border:1px solid var(--line);border-radius:12px;padding:8px 8px 8px 14px}
.dsst-cmd code{background:none;padding:0;white-space:nowrap;overflow-x:auto}
.dsst-cmd code::before{content:"$ ";color:var(--g3)}
.dsst-copy{flex:none;font:600 12.5px Manrope,sans-serif;border:1px solid var(--line);background:transparent;color:var(--g1);border-radius:8px;padding:5px 11px;cursor:pointer}
.dsst-copy:hover{background:#fff;color:#0A0A0A}
/* light bands */
.dsst-light{background:linear-gradient(#C9C9C9 0%,#fff 24%);color:#0A0A0A}
.dsst-light .dsst-k{color:#5F5F66}
.dsst-light code{background:#ececef;color:#0A0A0A}
.dsst-two{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:48px;align-items:start}
.dsst-does{list-style:none;margin:0;padding:0}
.dsst-does li{position:relative;padding:8px 0 8px 22px;color:#3a3a40;font-size:15.5px}
.dsst-does li::before{content:"";position:absolute;left:0;top:17px;width:8px;height:8px;border-radius:2px;background:#0A0A0A}
.dsst-does b{color:#0A0A0A;font-weight:600}
.dsst-spec{width:100%;border-collapse:collapse;border:1px solid #e2e2e5;border-radius:18px;overflow:hidden;background:#fff;font-size:14.5px}
.dsst-spec th,.dsst-spec td{text-align:left;padding:13px 18px;border-top:1px solid #ececef;vertical-align:top}
.dsst-spec tr:first-child th,.dsst-spec tr:first-child td{border-top:0}
.dsst-spec th{width:38%;font:600 11.5px Manrope,sans-serif;letter-spacing:.1em;text-transform:uppercase;color:#5F5F66;background:#F7F7F8}
.dsst-spec td{color:#0A0A0A}
.dsst-film{position:relative;border:1px solid #e2e2e5;border-radius:24px;overflow:hidden;background:#0A0A0A;margin-top:56px}
.dsst-film video{display:block;width:100%;height:auto}
.dsst .dsst-play,.dsst .dsst-play:focus{position:absolute;inset:0;margin:auto;width:84px;height:84px;padding:0;border-radius:50%;border:0;background:#0A0A0A;color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 0 0 8px rgba(10,10,10,.12),0 12px 40px rgba(0,0,0,.35);transition:transform .25s cubic-bezier(.22,1,.36,1),background .2s;outline:none}
.dsst .dsst-play:hover{background:#0A0A0A;color:#fff;transform:scale(1.08)}
.dsst .dsst-play:focus-visible{outline:3px solid #fff;outline-offset:4px}
.dsst-play svg{width:30px;height:30px;margin-left:4px}
.dsst-film.is-playing .dsst-play{display:none}
@media(max-width:600px){.dsst .dsst-play{width:62px;height:62px}.dsst-play svg{width:22px;height:22px}}
.dsst-cap{font-size:13px;color:#5F5F66;margin-top:12px}
.dsst-zip{list-style:none;margin:0;padding:0}
.dsst-zip li{position:relative;padding:7px 0 7px 28px;color:#3a3a40;font-size:15px}
.dsst-zip li::before{content:"";position:absolute;left:2px;top:14px;width:12px;height:6px;border-left:2px solid #0A0A0A;border-bottom:2px solid #0A0A0A;transform:rotate(-45deg)}
.dsst-codebox{background:#0f1113;border-radius:18px;overflow:hidden;border:1px solid #1f2226}
.dsst-codebox-h{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid #1f2226;color:#B3B3B3;font:13px ui-monospace,Menlo,monospace}
.dsst .dsst-codebox pre code{background:none;padding:0;border-radius:0;color:inherit;font:inherit}
.dsst-codebox pre{margin:0;padding:18px;overflow:auto;max-height:420px;font:13px/1.7 ui-monospace,SFMono-Regular,Menlo,monospace;color:#d6d6da;background:none;border:0;white-space:pre}
/* faq */
.dsst-faq{border-top:1px solid #e2e2e5}
.dsst-faq details{border-bottom:1px solid #e2e2e5}
.dsst-faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:16px;padding:18px 0;font:600 17px Manrope,sans-serif;color:#0A0A0A}
.dsst-faq summary::-webkit-details-marker{display:none}
.dsst-faq summary::after{content:"+";font-weight:500;font-size:22px;line-height:1;transition:transform .25s}
.dsst-faq details[open] summary::after{transform:rotate(45deg)}
.dsst-faq p{color:#3a3a40;max-width:760px;padding-bottom:12px}
/* feedback */
.dsst-fb{background:#F4F4F5;border-radius:24px;padding:clamp(22px,3vw,34px)}
.dsst-fb label{display:block;font:600 12px Manrope,sans-serif;letter-spacing:.1em;text-transform:uppercase;color:#5F5F66;margin:18px 0 8px}
.dsst-fb textarea,.dsst-fb input[type=email]{width:100%;border:1px solid #d6d6da;border-radius:14px;background:#fff;padding:13px 15px;font:15px Montserrat,sans-serif;color:#0A0A0A}
.dsst-fb textarea{min-height:130px;resize:vertical}
.dsst-fb textarea:focus,.dsst-fb input:focus{outline:2px solid #0A0A0A;outline-offset:1px}
.dsst-seg{display:flex;gap:8px;flex-wrap:wrap}
.dsst-seg input{position:absolute;opacity:0;pointer-events:none}
.dsst-seg span{display:inline-block;padding:8px 16px;border-radius:999px;border:1px solid #d6d6da;background:#fff;font:600 14px Manrope,sans-serif;cursor:pointer}
.dsst-seg input:checked+span{background:#0A0A0A;color:#fff;border-color:#0A0A0A}
.dsst-seg input:focus-visible+span{outline:2px solid #0A0A0A;outline-offset:2px}
.dsst-hp{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}
.dsst-fb .dsst-send{margin-top:18px;width:auto;padding:0 30px;background:#0A0A0A;color:#fff!important;border-color:#0A0A0A}
.dsst-fb .dsst-send:hover{background:#333}
.dsst-fb small{display:block;color:#6E6E73;font-size:13px;margin-top:8px}
.dsst-msg{margin-top:14px;font-size:14.5px;font-weight:500}
.dsst-msg.ok{color:#0a7a3e}.dsst-msg.err{color:#b42318}
/* cards */
.dsst-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}
.dsst-card{display:flex;flex-direction:column;border:1px solid var(--line);background:var(--card);border-radius:22px;overflow:hidden;text-decoration:none!important;color:#fff!important;transition:border-color .3s,transform .3s}
.dsst-card:hover{border-color:rgba(255,255,255,.3);transform:translateY(-4px)}
.dsst-card-img{aspect-ratio:16/10;background:#111315;overflow:hidden}
.dsst-card-img img{display:block;width:100%;height:100%;object-fit:cover}
.dsst-card-b{padding:20px 22px 22px;display:flex;flex-direction:column;gap:6px;flex:1}
.dsst-card-b h3{margin:0;font-size:18px}
.dsst-card-b p{color:var(--g2);font-size:14.5px;margin:0}
.dsst-card-f{margin-top:auto;padding-top:10px;display:flex;justify-content:space-between;align-items:center;font:600 15px Manrope,sans-serif}
.dsst-card-f span:last-child{display:inline-flex;align-items:center;gap:6px;color:var(--g2);font-size:14px}
.dsst-light .dsst-card{background:#F4F4F5;border-color:transparent;color:#0A0A0A!important}
.dsst-light .dsst-card-b p,.dsst-light .dsst-card-f span:last-child{color:#5F5F66}
.dsst-empty{text-align:center;color:var(--g2);border:1px dashed var(--line);border-radius:24px;padding:40px 20px;margin-top:24px}
.dsst-arch-h{text-align:center;padding-bottom:50px}
.dsst-arch-h h1{max-width:900px;margin:0 auto 16px;font-size:clamp(34px,5vw,55px);text-wrap:balance}
.dsst-arch-h .dsst-crumb{margin-bottom:18px}
.dsst-arch-h p{max-width:640px;margin:0 auto;color:var(--g2);font-size:17px}
/* code peek dialog */
.dsst-dlg{border:0;padding:0;background:transparent;max-width:min(860px,94vw);width:100%}
.dsst-dlg::backdrop{background:rgba(0,0,0,.7);backdrop-filter:blur(3px)}
.dsst-dlg .dsst-codebox-h button{background:none;border:1px solid #2a2e33;color:#fff;border-radius:8px;padding:4px 10px;cursor:pointer;font:600 12.5px Manrope,sans-serif}
/* motion */
@keyframes dsstUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
.dsst-in>*{animation:dsstUp .9s cubic-bezier(.22,1,.36,1) both}
.dsst-in>*:nth-child(2){animation-delay:.1s}.dsst-in>*:nth-child(3){animation-delay:.2s}
.dsst-fade{opacity:0;transform:translateY(24px);transition:opacity .8s cubic-bezier(.22,1,.36,1),transform .8s cubic-bezier(.22,1,.36,1)}
.dsst-fade.is-in{opacity:1;transform:none}
@media(max-width:960px){.dsst-top{grid-template-areas:"gal" "box" "run";grid-template-rows:auto}.dsst-top,.dsst-two{grid-template-columns:minmax(0,1fr)}.dsst-box{position:static}.dsst-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:767px){.dsst-hero{padding-top:100px}}
@media(max-width:600px){.dsst-grid{grid-template-columns:minmax(0,1fr)}.dsst-box,.dsst-run{padding:20px}.dsst-thumbs button{flex-basis:78px}.dsst-spec th{width:42%}.dsst-spec th,.dsst-spec td{padding:12px 14px}}
@media(prefers-reduced-motion:reduce){.dsst-in>*,.dsst-fade{animation:none!important;opacity:1!important;transform:none!important;transition:none!important}}
</style>
	<?php
}

add_action( 'wp_head', function () {
	if ( ds_st_is_view() ) ds_st_css();
} );

/* ---------- Product card ---------- */
function ds_st_card( $d, $img_html ) {
	$arrow = '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 8h11M9 3.5 13.5 8 9 12.5"/></svg>';
	?>
<a class="dsst-card" href="<?php echo esc_url( $d['url'] ); ?>">
  <div class="dsst-card-img"><?php echo $img_html; // built with wp_get_attachment_image or escaped ?></div>
  <div class="dsst-card-b">
    <h3><?php echo esc_html( $d['title'] ); ?></h3>
    <?php if ( $d['p_pitch'] ) : ?><p><?php echo esc_html( $d['p_pitch'] ); ?></p><?php endif; ?>
    <div class="dsst-card-f"><span><?php echo esc_html( ds_st_price( $d['p_price'] ) ); ?></span><span>View <?php echo $arrow; ?></span></div>
  </div>
</a>
	<?php
}

function ds_st_card_img( $id, $d ) {
	if ( has_post_thumbnail( $id ) ) return get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy', 'alt' => esc_attr( $d['title'] ) ) );
	if ( $d['gallery'] ) return '<img src="' . esc_url( $d['gallery'][0]['src'] ) . '" alt="' . esc_attr( $d['title'] ) . '" loading="lazy">';
	return '';
}

/* ---------- Single product ---------- */
function ds_st_render_product( $d, $more = array() ) {
	$price   = ds_st_price( $d['p_price'] );
	$buy     = $d['p_buy_url'];
	$checks  = ds_st_lines( $d['p_checks'] );
	$trust   = ds_st_lines( $d['p_trust'] );
	$steps   = ds_st_lines( $d['p_steps'] );
	$does    = ds_st_lines( $d['p_does'] );
	$specs   = ds_st_lines( $d['p_specs'] );
	$zip     = ds_st_lines( $d['p_zip'] );
	$faq     = ds_st_lines( $d['p_faq'] );
	$gal     = $d['gallery'];
	$cmds    = array();
	$ext     = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 11 11 5M6 5h5v5"/></svg>';
	?>
<main id="content" class="dsst">
  <section class="dsst-hero dsst-band" style="padding-bottom:70px">
    <div class="dsst-wrap">
      <nav class="dsst-crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> / <a href="<?php echo esc_url( home_url( '/store/' ) ); ?>">Store</a> / <?php echo esc_html( $d['title'] ); ?></nav>
      <div class="dsst-top">
        <div class="dsst-galw dsst-in">
          <?php
          $slides = array();
          if ( $d['p_video'] ) $slides[] = array( 'type' => 'video', 'src' => $d['p_video'], 'thumb' => $gal ? $gal[0]['src'] : '', 'alt' => $d['title'] . ' video' );
          foreach ( $gal as $g ) $slides[] = array( 'type' => 'img', 'src' => $g['src'], 'thumb' => $g['src'], 'alt' => $g['alt'] );
          $n = count( $slides );
          if ( $n ) : $first = $slides[0];
          ?>
          <div class="dsst-gal" data-n="<?php echo (int) $n; ?>">
            <div class="dsst-gal-main">
              <?php if ( $d['p_video'] ) : ?><video id="dsst-vid" src="<?php echo esc_url( $d['p_video'] ); ?>" autoplay muted loop playsinline preload="auto"<?php echo $gal ? ' poster="' . esc_url( $gal[0]['src'] ) . '"' : ''; ?> aria-label="<?php echo esc_attr( $first['alt'] ); ?>"<?php echo 'video' === $first['type'] ? '' : ' hidden'; ?>></video><?php endif; ?>
              <img id="dsst-main" src="<?php echo esc_url( 'img' === $first['type'] ? $first['src'] : ( $gal ? $gal[0]['src'] : '' ) ); ?>" alt="<?php echo esc_attr( 'img' === $first['type'] ? $first['alt'] : '' ); ?>"<?php echo 'img' === $first['type'] ? ' fetchpriority="high"' : ' hidden'; ?>>
            </div>
            <?php if ( $n > 1 ) : ?>
            <div class="dsst-ctrl">
              <button type="button" class="dsst-nav" data-step="-1" aria-label="Previous"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3 5 8l5 5"/></svg></button>
              <div class="dsst-prog" aria-hidden="true"><i style="width:<?php echo esc_attr( round( 100 / $n, 3 ) ); ?>%"></i></div>
              <span class="dsst-count" aria-live="polite"><b>1</b> / <?php echo (int) $n; ?></span>
              <button type="button" class="dsst-nav" data-step="1" aria-label="Next"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg></button>
            </div>
            <?php endif; ?>
          </div>
          <?php if ( $n > 1 ) : ?>
          <div class="dsst-thumbs" aria-label="Media">
            <?php foreach ( $slides as $i => $sl ) : ?><button type="button" class="<?php echo 0 === $i ? 'is-on' : ''; ?><?php echo 'video' === $sl['type'] ? ' is-video' : ''; ?>" data-i="<?php echo (int) $i; ?>" data-type="<?php echo esc_attr( $sl['type'] ); ?>" data-src="<?php echo esc_url( $sl['src'] ); ?>" data-alt="<?php echo esc_attr( $sl['alt'] ); ?>" aria-label="<?php echo 'video' === $sl['type'] ? 'Play video' : 'Show screenshot ' . (int) $i; ?>"><img src="<?php echo esc_url( $sl['thumb'] ); ?>" alt="" loading="lazy"></button><?php endforeach; ?>
          </div>
          <?php endif; endif; ?>
        </div>

          <?php if ( $steps ) : ?>
          <div class="dsst-run" id="get-it-running">
            <div class="dsst-run-h"><span class="dsst-k">Get it running</span><button type="button" class="dsst-copyall" data-copyall>Copy all</button></div>
            <ol class="dsst-steps">
            <?php foreach ( $steps as $s ) : list( $t, $txt, $cmd ) = ds_st_parts( $s, 3 ); if ( $cmd ) $cmds[] = $cmd; ?>
              <li><b><?php echo esc_html( $t ); ?></b><?php if ( $txt ) : ?><p><?php echo ds_st_inline( $txt ); ?></p><?php endif; ?>
              <?php if ( $cmd ) : ?><div class="dsst-cmd"><code><?php echo esc_html( $cmd ); ?></code><button type="button" class="dsst-copy" data-copy="<?php echo esc_attr( $cmd ); ?>">Copy</button></div><?php endif; ?></li>
            <?php endforeach; ?>
            </ol>
            <textarea hidden id="dsst-allcmds"><?php echo esc_textarea( implode( "\n", $cmds ) ); ?></textarea>
          </div>
          <?php endif; ?>

        <aside class="dsst-box dsst-in" aria-label="Buy <?php echo esc_attr( $d['title'] ); ?>">
          <h1><?php echo esc_html( $d['title'] ); ?></h1>
          <?php if ( $price ) : ?><div class="dsst-price"><?php echo esc_html( $price ); ?> <small style="font-size:14px;color:var(--g3);font-weight:500">USD</small></div><?php endif; ?>
          <?php if ( $d['p_pitch'] ) : ?><p class="dsst-pitch"><?php echo esc_html( $d['p_pitch'] ); ?></p><?php endif; ?>
          <?php if ( $checks ) : ?><ul class="dsst-checks"><?php foreach ( $checks as $c ) : ?><li><?php echo esc_html( $c ); ?></li><?php endforeach; ?></ul><?php endif; ?>
          <div class="dsst-stack">
            <?php if ( $buy ) : ?>
            <a class="dsst-btn is-solid" href="<?php echo esc_url( $buy ); ?>" data-gumroad-overlay-checkout="true" target="_blank" rel="noopener">Buy<?php echo $price ? ' · ' . esc_html( $price ) : ''; ?></a>
            <?php else : ?>
            <span class="dsst-btn is-solid is-off" aria-disabled="true">Buy<?php echo $price ? ' · ' . esc_html( $price ) : ''; ?></span>
            <?php endif; ?>
            <?php if ( $d['p_demo_url'] ) : ?><a class="dsst-btn" href="<?php echo esc_url( $d['p_demo_url'] ); ?>" target="_blank" rel="noopener">Live preview <?php echo $ext; ?></a><?php endif; ?>
          </div>
          <?php if ( ! $buy ) : ?><p class="dsst-soon">Checkout opens soon. Ask a question below to hear when it is live.</p><?php endif; ?>
          <div class="dsst-row2">
            <?php if ( trim( $d['p_code'] ) ) : ?><button type="button" class="dsst-btn is-sm" data-peek>Code peek</button><?php endif; ?>
            <a class="dsst-btn is-sm" href="#feedback">Feedback</a>
          </div>
          <?php if ( $trust ) : ?><ul class="dsst-trust"><?php foreach ( $trust as $t ) : ?><li><?php echo esc_html( $t ); ?></li><?php endforeach; ?></ul><?php endif; ?>
        </aside>
      </div>
    </div>
  </section>

  <section class="dsst-light dsst-band">
    <div class="dsst-wrap">
      <?php if ( $does || $specs ) : ?>
      <div class="dsst-two">
        <div class="dsst-fx">
          <span class="dsst-k">What it does</span>
          <?php if ( $d['p_does_title'] ) : ?><h2><?php echo esc_html( $d['p_does_title'] ); ?></h2><?php endif; ?>
          <?php if ( $does ) : ?><ul class="dsst-does"><?php foreach ( $does as $l ) : list( $a, $b ) = ds_st_parts( $l, 2 ); ?><li><?php echo $b ? '<b>' . esc_html( $a ) . ':</b> ' . ds_st_inline( $b ) : ds_st_inline( $a ); ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <?php if ( $specs ) : ?>
        <table class="dsst-spec dsst-fx"><tbody>
          <?php foreach ( $specs as $l ) : list( $a, $b ) = ds_st_parts( $l, 2 ); ?><tr><th scope="row"><?php echo esc_html( $a ); ?></th><td><?php echo ds_st_inline( $b ); ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ( $d['p_video'] ) : ?>
      <div class="dsst-fx">
        <div class="dsst-film"><video src="<?php echo esc_url( $d['p_video'] ); ?>" muted loop playsinline preload="metadata"<?php echo $gal ? ' poster="' . esc_url( $gal[0]['src'] ) . '"' : ''; ?>></video><button type="button" class="dsst-play" aria-label="Play video"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15a1 1 0 0 0 1.52.85l12-7.5a1 1 0 0 0 0-1.7l-12-7.5A1 1 0 0 0 7 4.5z"/></svg></button></div>
        <?php if ( $d['p_video_cap'] ) : ?><p class="dsst-cap"><?php echo esc_html( $d['p_video_cap'] ); ?></p><?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ( $zip || trim( $d['p_code'] ) ) : ?>
      <div class="dsst-two" style="margin-top:64px">
        <?php if ( $zip ) : ?><div class="dsst-fx"><span class="dsst-k">What is in the zip</span><ul class="dsst-zip"><?php foreach ( $zip as $z ) : ?><li><?php echo ds_st_inline( $z ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if ( trim( $d['p_code'] ) ) : ?>
        <div class="dsst-fx" id="code-peek"><span class="dsst-k">Code peek</span>
          <div class="dsst-codebox"><div class="dsst-codebox-h"><span><?php echo esc_html( $d['p_code_file'] ); ?></span><span>read only</span></div><pre><code><?php echo esc_html( $d['p_code'] ); ?></code></pre></div>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ( $faq ) : ?>
      <div style="margin-top:72px" class="dsst-fx">
        <span class="dsst-k">Questions</span>
        <div class="dsst-faq">
          <?php foreach ( $faq as $i => $l ) : list( $q, $a ) = ds_st_parts( $l, 2 ); ?>
          <details<?php echo 0 === $i ? ' open' : ''; ?>><summary><?php echo esc_html( $q ); ?></summary><p><?php echo ds_st_inline( $a ); ?></p></details>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="dsst-two" style="margin-top:72px" id="feedback">
        <div class="dsst-fx">
          <h2 style="margin-bottom:12px">Still have a question or an idea?</h2>
          <p style="color:#3a3a40">Ask before you buy, or tell me what would make <?php echo esc_html( $d['title'] ); ?> right for you. I read every message and answer by email.</p>
        </div>
        <form class="dsst-fb dsst-fx" data-fb novalidate>
          <input type="hidden" name="product" value="<?php echo (int) $d['id']; ?>">
          <div class="dsst-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <label style="margin-top:0">About</label>
          <div class="dsst-seg" role="radiogroup" aria-label="About">
            <label style="margin:0;letter-spacing:0;text-transform:none"><input type="radio" name="kind" value="Question" checked><span>Question</span></label>
            <label style="margin:0;letter-spacing:0;text-transform:none"><input type="radio" name="kind" value="Improvement"><span>Improvement</span></label>
            <label style="margin:0;letter-spacing:0;text-transform:none"><input type="radio" name="kind" value="Problem"><span>Problem</span></label>
          </div>
          <label for="dsst-m">Your message</label>
          <textarea id="dsst-m" name="message" required maxlength="3000" placeholder="What would you like to know? Browsers, frameworks, the licence, what is in the zip..."></textarea>
          <label for="dsst-e">Your email</label>
          <input id="dsst-e" type="email" name="email" required maxlength="190" placeholder="you@example.com" autocomplete="email">
          <small>Only used to answer you. No newsletter.</small>
          <button type="submit" class="dsst-btn dsst-send">Send</button>
          <div class="dsst-msg" role="status" aria-live="polite"></div>
        </form>
      </div>

      <?php if ( $more ) : ?>
      <div style="margin-top:80px">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap"><h2>More like this</h2><a href="<?php echo esc_url( home_url( '/store/' ) ); ?>" style="font:600 14px Manrope,sans-serif">All products</a></div>
        <div class="dsst-grid"><?php foreach ( $more as $m ) ds_st_card( $m['d'], $m['img'] ); ?></div>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <?php if ( trim( $d['p_code'] ) ) : ?>
  <dialog class="dsst-dlg" id="dsst-peek" aria-label="Code peek">
    <div class="dsst-codebox"><div class="dsst-codebox-h"><span><?php echo esc_html( $d['p_code_file'] ); ?></span><button type="button" data-close>Close</button></div><pre><code><?php echo esc_html( $d['p_code'] ); ?></code></pre></div>
  </dialog>
  <?php endif; ?>
</main>
	<?php
}

function ds_st_script() {
	$rest = esc_url_raw( rest_url( 'ds/v1/feedback' ) );
	?>
<script id="ds-st-js">
(function(){
  var root=document.querySelector('.dsst'); if(!root) return;
  function copy(text,btn){
    var done=function(){ var o=btn.textContent; btn.textContent='Copied'; setTimeout(function(){btn.textContent=o;},1400); };
    if(navigator.clipboard){ navigator.clipboard.writeText(text).then(done,function(){}); }
    else { var t=document.createElement('textarea'); t.value=text; document.body.appendChild(t); t.select(); try{document.execCommand('copy');done();}catch(e){} t.remove(); }
  }
  root.querySelectorAll('[data-copy]').forEach(function(b){ b.addEventListener('click',function(){ copy(b.getAttribute('data-copy'),b); }); });
  var all=root.querySelector('[data-copyall]'), cmds=document.getElementById('dsst-allcmds');
  if(all&&cmds){ if(!cmds.value.trim()){ all.hidden=true; } all.addEventListener('click',function(){ copy(cmds.value,all); }); }
  var main=document.getElementById('dsst-main'), vid=document.getElementById('dsst-vid'), gal=root.querySelector('.dsst-gal');
  var thumbs=[].slice.call(root.querySelectorAll('.dsst-thumbs button')), cur=0;
  function go(i){
    if(!thumbs.length) return;
    cur=(i+thumbs.length)%thumbs.length; var b=thumbs[cur];
    if(b.getAttribute('data-type')==='video'&&vid){ main.hidden=true; vid.hidden=false; try{vid.play();}catch(e){} }
    else { if(vid){ vid.pause(); vid.hidden=true; } main.src=b.getAttribute('data-src'); main.alt=b.getAttribute('data-alt'); main.hidden=false; }
    thumbs.forEach(function(x,j){ x.classList.toggle('is-on',j===cur); });
    var box=b.parentNode; box.scrollLeft=b.offsetLeft-box.clientWidth/2+b.clientWidth/2;
    var c=gal.querySelector('.dsst-count b'); if(c) c.textContent=cur+1;
    var p=gal.querySelector('.dsst-prog i'); if(p) p.style.width=((cur+1)/thumbs.length*100)+'%';
  }
  thumbs.forEach(function(b,j){ b.addEventListener('click',function(){ go(j); }); });
  root.querySelectorAll('.dsst-nav').forEach(function(b){ b.addEventListener('click',function(){ go(cur+parseInt(b.getAttribute('data-step'),10)); }); });
  if(gal){
    gal.addEventListener('keydown',function(e){ if(e.key==='ArrowRight'){go(cur+1);} if(e.key==='ArrowLeft'){go(cur-1);} });
    var sx=null; gal.addEventListener('touchstart',function(e){ sx=e.touches[0].clientX; },{passive:true});
    gal.addEventListener('touchend',function(e){ if(sx===null) return; var dx=e.changedTouches[0].clientX-sx; if(Math.abs(dx)>40) go(cur+(dx<0?1:-1)); sx=null; });
  }
  root.querySelectorAll('.dsst-film').forEach(function(w){
    var v=w.querySelector('video'), b=w.querySelector('.dsst-play'); if(!v||!b) return;
    b.addEventListener('click',function(){ v.controls=true; w.classList.add('is-playing'); var p=v.play(); if(p&&p.catch) p.catch(function(){}); });
    v.addEventListener('pause',function(){ if(!v.seeking){ w.classList.remove('is-playing'); v.controls=false; } });
  });
  var dlg=document.getElementById('dsst-peek'), peek=root.querySelector('[data-peek]');
  if(dlg&&peek&&dlg.showModal){
    peek.addEventListener('click',function(){ dlg.showModal(); });
    dlg.querySelector('[data-close]').addEventListener('click',function(){ dlg.close(); });
    dlg.addEventListener('click',function(e){ if(e.target===dlg) dlg.close(); });
  } else if(peek){ peek.addEventListener('click',function(){ var c=document.getElementById('code-peek'); if(c) c.scrollIntoView({behavior:'smooth'}); }); }
  var f=root.querySelector('[data-fb]');
  if(f){
    var t0=Date.now();
    f.addEventListener('submit',function(e){
      e.preventDefault();
      var msg=f.querySelector('.dsst-msg'), btn=f.querySelector('button[type=submit]');
      var m=f.message.value.trim(), em=f.email.value.trim();
      msg.className='dsst-msg';
      if(m.length<5){ msg.textContent='Please write a short message.'; msg.classList.add('err'); f.message.focus(); return; }
      if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)){ msg.textContent='Please add a valid email so I can answer you.'; msg.classList.add('err'); f.email.focus(); return; }
      btn.disabled=true; btn.textContent='Sending...';
      var kind=(f.querySelector('input[name=kind]:checked')||{}).value||'Question';
      fetch(<?php echo wp_json_encode( $rest ); ?>,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({product:f.product.value,kind:kind,message:m,email:em,website:f.website.value,t:Math.round((Date.now()-t0)/1000)})})
        .then(function(r){ return r.json().then(function(j){ return {ok:r.ok,j:j}; }); })
        .then(function(res){
          if(res.ok){ msg.textContent='Thanks, your message was sent. I will reply by email.'; msg.classList.add('ok'); f.reset(); }
          else { msg.textContent=(res.j&&res.j.message)||'Something went wrong. Please email hello@devshaarif.com.'; msg.classList.add('err'); }
        })
        .catch(function(){ msg.textContent='Something went wrong. Please email hello@devshaarif.com.'; msg.classList.add('err'); })
        .then(function(){ btn.disabled=false; btn.textContent='Send'; });
    });
  }
  var still=window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fades=root.querySelectorAll('.dsst-fx,.dsst-card');
  fades.forEach(function(el){ el.classList.add('dsst-fade'); });
  if('IntersectionObserver' in window && !still){
    var io=new IntersectionObserver(function(es){ es.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('is-in'); io.unobserve(e.target);} }); },{threshold:.12});
    fades.forEach(function(el){ io.observe(el); });
  } else { fades.forEach(function(el){ el.classList.add('is-in'); }); }
})();
</script>
	<?php
}

/* ---------- Store page ---------- */
function ds_st_render_archive() {
	get_header();
	$current = is_tax( 'ds_product_type' ) ? get_queried_object() : null;
	?>
<main id="content" class="dsst">
  <section class="dsst-hero dsst-band" style="padding-bottom:20px">
    <div class="dsst-wrap dsst-arch-h dsst-in">
      <nav class="dsst-crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> / <?php echo $current ? '<a href="' . esc_url( home_url( '/store/' ) ) . '">Store</a> / ' . esc_html( $current->name ) : 'Store'; ?></nav>
      <h1><?php echo $current ? esc_html( $current->name ) : '<span class="dsst-muted">Templates and tools</span> I build and use myself.'; ?></h1>
      <p><?php echo $current && $current->description ? esc_html( $current->description ) : 'Production ready code with a live preview, so you can see it working before you buy. Pay once, use it in your own and client projects.'; ?></p>
    </div>
  </section>
  <section class="dsst-band" style="padding-top:30px">
    <div class="dsst-wrap">
    <?php if ( have_posts() ) : ?>
      <div class="dsst-grid">
      <?php while ( have_posts() ) : the_post(); $id = get_the_ID(); $d = ds_st_data( $id ); ds_st_card( $d, ds_st_card_img( $id, $d ) ); endwhile; ?>
      </div>
      <?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
      <?php if ( $GLOBALS['wp_query']->found_posts < 3 && ! $current ) : ?><div class="dsst-empty">More templates are on the way.</div><?php endif; ?>
    <?php else : ?>
      <div class="dsst-empty">The first products are on the way.</div>
    <?php endif; ?>
    </div>
  </section>
</main>
	<?php
	ds_st_script();
	get_footer();
}

/* ---------- Render ---------- */
add_action( 'template_redirect', function () {
	if ( is_singular( 'ds_product' ) ) {
		get_header();
		while ( have_posts() ) {
			the_post();
			$id    = get_the_ID();
			$terms = wp_get_post_terms( $id, 'ds_product_type', array( 'fields' => 'ids' ) );
			$args  = array( 'post_type' => 'ds_product', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => array( $id ), 'no_found_rows' => true );
			if ( $terms && ! is_wp_error( $terms ) ) $args['tax_query'] = array( array( 'taxonomy' => 'ds_product_type', 'terms' => $terms ) );
			$more = array();
			foreach ( get_posts( $args ) as $p ) { $md = ds_st_data( $p->ID ); $more[] = array( 'd' => $md, 'img' => ds_st_card_img( $p->ID, $md ) ); }
			ds_st_render_product( ds_st_data( $id ), $more );
		}
		ds_st_script();
		get_footer();
		exit;
	}
	if ( is_post_type_archive( 'ds_product' ) || is_tax( 'ds_product_type' ) ) { ds_st_render_archive(); exit; }
}, 20 );

/* ---------- Feedback form: emails the site owner ---------- */
add_action( 'rest_api_init', function () {
	register_rest_route( 'ds/v1', '/feedback', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			if ( '' !== (string) $r->get_param( 'website' ) || (int) $r->get_param( 't' ) < 3 ) {
				return new WP_REST_Response( array( 'ok' => true ), 200 ); // bot: pretend it worked
			}
			$pid   = absint( $r->get_param( 'product' ) );
			$msg   = trim( sanitize_textarea_field( (string) $r->get_param( 'message' ) ) );
			$email = sanitize_email( (string) $r->get_param( 'email' ) );
			$kind  = in_array( $r->get_param( 'kind' ), array( 'Question', 'Improvement', 'Problem' ), true ) ? $r->get_param( 'kind' ) : 'Question';
			if ( ! $pid || 'ds_product' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) return new WP_Error( 'bad', 'Unknown product.', array( 'status' => 400 ) );
			if ( strlen( $msg ) < 5 || strlen( $msg ) > 3000 ) return new WP_Error( 'bad', 'Please write a message between 5 and 3000 characters.', array( 'status' => 400 ) );
			if ( ! is_email( $email ) ) return new WP_Error( 'bad', 'Please add a valid email.', array( 'status' => 400 ) );
			$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$key = 'ds_fb_' . md5( $ip );
			$n   = (int) get_transient( $key );
			if ( $n >= 5 ) return new WP_Error( 'slow', 'Too many messages. Please try again in an hour or email hello@devshaarif.com.', array( 'status' => 429 ) );
			set_transient( $key, $n + 1, HOUR_IN_SECONDS );
			$title = get_the_title( $pid );
			$to    = get_option( 'ds_store_feedback_to' ) ? get_option( 'ds_store_feedback_to' ) : 'hello@devshaarif.com';
			$body  = "Product: {$title}\n" . get_permalink( $pid ) . "\n\nAbout: {$kind}\nFrom: {$email}\n\n{$msg}\n";
			$sent  = wp_mail( $to, "[Store] {$kind} about {$title}", $body, array( 'Reply-To: ' . $email ) );
			if ( ! $sent ) return new WP_Error( 'mail', 'The message could not be sent. Please email hello@devshaarif.com.', array( 'status' => 500 ) );
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		},
	) );
} );

/* ---------- Product schema (Rank Math) ---------- */
add_filter( 'rank_math/json_ld', function ( $data, $jsonld ) {
	if ( ! is_singular( 'ds_product' ) ) return $data;
	$id = get_queried_object_id();
	$d  = ds_st_data( $id );
	foreach ( $data as $k => $node ) {
		$t = isset( $node['@type'] ) ? (array) $node['@type'] : array();
		if ( array_intersect( $t, array( 'Article', 'BlogPosting', 'NewsArticle' ) ) ) unset( $data[ $k ] );
	}
	$images = array();
	foreach ( $d['gallery'] as $g ) $images[] = $g['src'];
	if ( ! $images && has_post_thumbnail( $id ) ) $images[] = get_the_post_thumbnail_url( $id, 'full' );
	$product = array(
		'@type'       => 'Product',
		'@id'         => $d['url'] . '#product',
		'name'        => $d['title'],
		'description' => $d['excerpt'] ? $d['excerpt'] : $d['p_pitch'],
		'url'         => $d['url'],
		'image'       => $images,
		'brand'       => array( '@type' => 'Brand', 'name' => 'DevShaarif' ),
		'category'    => 'Software template',
	);
	if ( (float) $d['p_price'] > 0 ) {
		$product['offers'] = array(
			'@type'         => 'Offer',
			'price'         => number_format( (float) $d['p_price'], 2, '.', '' ),
			'priceCurrency' => 'USD',
			'availability'  => $d['p_buy_url'] ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
			'url'           => $d['url'],
		);
	}
	$data['ds_product'] = $product;
	return $data;
}, 99, 2 );

/* ---------- Store page title and description ---------- */
add_filter( 'rank_math/frontend/title', function ( $t ) {
	return is_post_type_archive( 'ds_product' ) ? 'Store: Next.js Templates and Tools - Muhammad Shaarif' : $t;
} );
add_filter( 'rank_math/frontend/description', function ( $d ) {
	return is_post_type_archive( 'ds_product' ) ? 'Next.js and Tailwind templates and tools by Muhammad Shaarif, each with a live preview. Pay once, use them in your own and client projects.' : $d;
} );

/* ---------- Include products in the Rank Math sitemap ---------- */
add_filter( 'rank_math/sitemap/exclude_post_type', function ( $exclude, $type ) {
	return 'ds_product' === $type ? false : $exclude;
}, 10, 2 );
