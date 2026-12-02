<?php



declare(strict_types=1);

namespace PoseParquet\Core\Site;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Menus {

	public const PRINCIPAL = 'pp_principal';
	public const LEGAL     = 'pp_pied_legal';
	public const OPTION    = 'pose_parquet_menus_version';
	public const VERSION   = 1;
	public const MAX_LIENS = 12;
	public const MAX_TEXTE = 40;

	public static function emplacements(): array {
		return [
			self::PRINCIPAL      => __( 'Menu principal', 'pose-parquet-core' ),
			'pp_pied_col_1'      => __( 'Pied de page — Colonne 1', 'pose-parquet-core' ),
			'pp_pied_col_2'      => __( 'Pied de page — Colonne 2', 'pose-parquet-core' ),
			'pp_pied_col_3'      => __( 'Pied de page — Colonne 3', 'pose-parquet-core' ),
			self::LEGAL          => __( 'Pied de page — Légal', 'pose-parquet-core' ),
		];
	}

	public static function register(): void {
		add_action( 'after_setup_theme', [ self::class, 'declarer' ], 20 );
		add_action( 'admin_init', [ self::class, 'initialiser' ] );
	}

	public static function declarer(): void {
		register_nav_menus( self::emplacements() );
	}

	public static function actif( string $emplacement ): bool {
		$lieux = get_nav_menu_locations();
		return ! empty( $lieux[ $emplacement ] ) && wp_get_nav_menu_object( (int) $lieux[ $emplacement ] ) !== false;
	}

	public static function pied_actif(): bool {
		foreach ( array_keys( self::emplacements() ) as $e ) {
			if ( $e !== self::PRINCIPAL && self::actif( $e ) ) {
				return true;
			}
		}
		return false;
	}

	public static function url_admin(): string {
		return admin_url( 'nav-menus.php' );
	}



	public static function pour_export(): ?array {
		$lieux = get_nav_menu_locations();
		$out   = [];
		foreach ( array_keys( self::emplacements() ) as $e ) {
			$menu = ! empty( $lieux[ $e ] ) ? wp_get_nav_menu_object( (int) $lieux[ $e ] ) : false;
			if ( ! $menu ) {
				continue;
			}
			$liens = [];
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
				if ( ! $item instanceof \WP_Post || (int) $item->menu_item_parent !== 0 ) {
					continue;
				}
				$lien    = self::lien( (string) $item->url );
				$libelle = trim( wp_strip_all_tags( html_entity_decode( (string) $item->title, ENT_QUOTES, 'UTF-8' ) ) );
				if ( $lien === null || $libelle === '' ) {
					continue;
				}
				$liens[] = [ 'libelle' => mb_substr( $libelle, 0, self::MAX_TEXTE ), 'lien' => $lien ];
				if ( count( $liens ) >= self::MAX_LIENS ) {
					break;
				}
			}
			$out[ $e ] = [
				'titre' => mb_substr( trim( wp_strip_all_tags( html_entity_decode( (string) $menu->name, ENT_QUOTES, 'UTF-8' ) ) ), 0, self::MAX_TEXTE ),
				'liens' => $liens,
			];
		}
		return $out ?: null;
	}



	public static function lien( string $url ): ?string {
		$url = trim( $url );
		if ( $url === '' || $url === '#' ) {
			return null;
		}
		$parts = wp_parse_url( $url );
		if ( $parts === false ) {
			return null;
		}
		if ( isset( $parts['scheme'] ) ) {
			if ( ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) || empty( $parts['host'] ) ) {
				return null;
			}
			$hote   = strtolower( (string) $parts['host'] );
			$locaux = array_filter( [ 'pose-parquet.com', 'www.pose-parquet.com', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ] );
			if ( ! in_array( $hote, $locaux, true ) ) {
				return esc_url_raw( $url, [ 'http', 'https' ] ) ?: null;
			}
		} elseif ( isset( $parts['host'] ) ) {
			return null;
		}
		$chemin = ltrim( (string) ( $parts['path'] ?? '' ), '/' );
		if ( ! preg_match( '#^[a-z0-9\-_/.]*$#', $chemin ) || str_contains( $chemin, '..' ) ) {
			return null;
		}
		$ancre = isset( $parts['fragment'] ) && preg_match( '/^[A-Za-z0-9\-_]+$/', $parts['fragment'] ) ? '#' . $parts['fragment'] : '';
		$lien  = $chemin . $ancre;
		return $lien === '' ? 'index.html' : $lien;
	}



	public static function initialiser(): void {
		if ( (int) get_option( self::OPTION, 0 ) >= self::VERSION || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$v     = MonSite::valeurs();
		$lieux = get_nav_menu_locations();
		$voit  = static fn( string $cle ): bool => ! empty( $v[ $cle . '_afficher' ] );
		$txt   = static fn( string $cle, string $defaut ): string => (string) ( $v[ $cle ] ?? '' ) !== '' ? (string) $v[ $cle ] : $defaut;

		$principal = [];
		$voulu     = array_map( 'trim', explode( ',', (string) ( $v['nav_ordre'] ?? '' ) ) );
		$connus    = [ 'guides' => 'guides/', 'motifs' => 'motifs/', 'tutoriels' => 'tutoriels/', 'inspiration' => 'inspiration/', 'outils' => 'outils/', 'blog' => 'blog/', 'a_propos' => 'a-propos/' ];
		$ordre     = array_values( array_unique( array_merge( array_intersect( $voulu, array_keys( $connus ) ), array_keys( $connus ) ) ) );
		foreach ( $ordre as $cle ) {
			if ( $voit( 'nav_' . $cle ) ) {
				$principal[] = [ $txt( 'nav_' . $cle, ucfirst( $cle ) ), $connus[ $cle ] ];
			}
		}

		$pied = static function ( array $liens ) use ( $voit, $txt ): array {
			$out = [];
			foreach ( $liens as [ $cle, $chemin, $defaut ] ) {
				if ( $voit( 'pied_' . $cle ) ) {
					$out[] = [ $txt( 'pied_' . $cle, $defaut ), $chemin ];
				}
			}
			return $out;
		};

		$menus = [
			self::PRINCIPAL  => [ __( 'Menu principal', 'pose-parquet-core' ), $principal ],
			'pp_pied_col_1' => [ $txt( 'pied_col_comprendre', 'Comprendre' ), array_merge( $pied( [ [ 'guides', 'guides/', 'Guides' ], [ 'motifs', 'motifs/', 'Motifs' ], [ 'tutoriels', 'tutoriels/', 'Tutoriels' ] ] ), [ [ 'Blog', 'blog/' ] ] ) ],
			'pp_pied_col_2' => [ $txt( 'pied_col_outils', 'Outils' ), $pied( [ [ 'studio', 'outils/studio.html', 'Visualiser ma pièce' ], [ 'plan', 'outils/simulateur-pose.html', 'Mode Plan' ], [ 'inspiration', 'inspiration/', 'Inspiration' ] ] ) ],
			'pp_pied_col_3' => [ $txt( 'pied_col_apropos', 'À propos' ), $pied( [ [ 'methode', 'a-propos/methode-editoriale.html', 'Notre méthode' ], [ 'contact', 'contact/', 'Contact' ], [ 'projet', 'projet/', 'Votre projet' ] ] ) ],
			self::LEGAL      => [ __( 'Mentions légales', 'pose-parquet-core' ), [ [ 'Mentions légales', 'mentions-legales/' ], [ 'Confidentialité et cookies', 'confidentialite/' ], [ 'Plan du site', 'plan-du-site/' ] ] ],
		];

		foreach ( $menus as $emplacement => [ $nom, $liens ] ) {
			if ( ! empty( $lieux[ $emplacement ] ) && wp_get_nav_menu_object( (int) $lieux[ $emplacement ] ) ) {
				continue;
			}
			$existant = wp_get_nav_menu_object( $nom );
			$id       = $existant ? (int) $existant->term_id : wp_create_nav_menu( $nom );
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			if ( ! $existant ) {
				foreach ( $liens as $i => [ $libelle, $chemin ] ) {
					wp_update_nav_menu_item(
						$id,
						0,
						[
							'menu-item-title'    => $libelle,
							'menu-item-url'      => '/' . $chemin,
							'menu-item-type'     => 'custom',
							'menu-item-status'   => 'publish',
							'menu-item-position' => $i + 1,
						]
					);
				}
			}
			$lieux[ $emplacement ] = $id;
		}
		set_theme_mod( 'nav_menu_locations', $lieux );
		update_option( self::OPTION, self::VERSION, false );
	}
}
