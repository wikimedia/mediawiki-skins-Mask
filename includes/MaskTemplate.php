<?php
/**
 * Mask skin stuff.
 *
 * @file
 * @ingroup Skins
 * @author Calimonius the Estrange
 * @author Jack Phoenix
 * @authors Whoever wrote monobook
 * @date 2013
 */

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Sanitizer;
use MediaWiki\SpecialPage\SpecialPage;
use MediaWiki\Title\Title;

/**
 * Main skin class
 * @ingroup Skins
 */
class MaskTemplate extends BaseTemplate {

	/**
	 * Backwards compatibility method to get personal tools the "classic way" that doesn't trigger
	 * deprecation warnings (T422975).
	 *
	 * @return array
	 */
	private function getPersonalToolsClassic() {
		$cNav = $this->get( 'content_navigation' );
		$personalTools = array_merge(
			$cNav['user-interface-preferences'],
			$cNav['user-page'],
			$cNav['notifications'],
			$cNav['user-menu']
		);

		return $this->getSkin()->getPersonalToolsForMakeListItem( $personalTools );
	}

	/**
	 * Backwards compatibility method to get content actions the "classic way" that doesn't trigger
	 * deprecation warnings (T423303).
	 *
	 * @return array
	 */
	private function getContentActionsClassic() {
		$cNav = $this->get( 'content_navigation' );
		$contentActions = [];
		$menus = $this->getSkin()->getOptions()['menus'];
		$contentActionMenus = array_diff( $menus, [
			'user-menu', 'notifications', 'user-interface-preferences', 'user-page'
		] );
		foreach ( $contentActionMenus as $key ) {
			$contentActions = array_merge( $contentActions, $cNav[$key] );
		}
		return $contentActions;
	}

	/**
	 * Template filter callback for Mask skin.
	 * Takes an associative array of data set from a SkinTemplate-based
	 * class, and a wrapper for MediaWiki's localization database, and
	 * outputs a formatted page.
	 */
	function execute() {
		global $wgMaskSkinHostLink;

		$skin = $this->getSkin();
		$this->data['pageLanguage'] = $skin->getTitle()->getPageLanguage()->getHtmlCode();

	?><div id="globalWrapper">
		<div id="top-container">
			<div id="nav-container">
				<div id="top-coin" class="portlet" role="banner">
					<?php
					echo Html::element(
						'a',
						[
							'href' => $this->data['nav_urls']['mainpage']['href'],
							'style' => 'background-image: url(' . $this->getLogoURL() . ');'
						]
						+ Linker::tooltipAndAccesskeyAttribs( 'p-logo' )
					);
					?>
				</div>
				<div id="menu-left">
				<?php
					$this->renderNavigation( 'mask-menu-left', 'menu-left' );
				?>
				</div>
				<div id="menu-right">
				<?php
					$this->renderNavigation( 'mask-menu-right', 'menu-right' );
				?>
				</div>
			</div>
		</div>
	<div id="content-container">
		<div id="paper-top">
		</div>
		<div id="border-top">
		</div>
		<div id="content" class="mw-body-primary" role="main">
			<a id="top"></a>
			<?php if ( $this->data['sitenotice'] ) { ?><div id="siteNotice">
				<?php $this->html( 'sitenotice' ) ?>
			</div><?php } ?>

			<div id="bodyContent" class="mw-body">
				<div id="siteSub">
					<?php $this->msg( 'tagline' ) ?>
				</div>
				<div id="contentSub"<?php $this->html( 'userlangattributes' ) ?>>
					<?php $this->html( 'subtitle' ) ?>
				</div>
				<?php
				if ( $this->data['undelete'] ) { ?>
					<div id="contentSub2">
						<?php $this->html( 'undelete' ) ?>
					</div>
					<?php
				}
				if ( $this->data['newtalk'] ) { ?>
					<div class="usermessage">
						<?php $this->html( 'newtalk' ) ?>
					</div>
				<?php } ?>
				<div id="jump-to-nav"></div>
				<a class="mw-jump-link" href="#nav-container"><?php $this->msg( 'mask-jump-to-navigation' ) ?></a>
				<a class="mw-jump-link" href="#searchInput"><?php $this->msg( 'mask-jump-to-search' ) ?></a>

				<!-- start content -->
				<?php $this->html( 'bodytext' ) ?>
				<?php if ( $this->data['catlinks'] ) { $this->html( 'catlinks' ); } ?>
				<!-- end content -->

				<?php if ( $this->data['dataAfterContent'] ) { $this->html( 'dataAfterContent' ); } ?>
				<div class="visualClear"></div>
			</div>
		</div>

		<div id="tools-bottom"<?php $this->html( 'userlangattributes' ) ?>>
			<div id="site-tools">
				<div class="portlet" id="p-personal" role="navigation">
					<div class="pBody">
						<ul<?php $this->html( 'userlangattributes' ) ?>>
							<?php
							foreach ( $this->getPersonalToolsClassic() as $key => $item ) {
								echo $this->makeListItem( $key, $item );
							}
							?>
						</ul>
					</div>
				</div>
				<?php
				$this->searchBox();
				?>
			</div>
			<div id="page-tools">
				<span id="page-title" lang="<?php $this->text( 'pageLanguage' ); ?>">
					<?php $this->html( 'title' ) ?>
				</span>:
				<?php $this->cactions(); ?>
			</div>
			<div class="visualClear"></div>
		</div>
		<div id="paper-bottom">
		</div>
		<div id="border-bottom">
		</div>
	</div>
	<div id="bottom-container">
		<div id="bottom-nav-container">
			<div id="bottom-coin" role="banner">
				<?php
				if ( $wgMaskSkinHostLink !== null ) {
					$url = $wgMaskSkinHostLink;
				} else {
					$title = Title::newFromText( $this->getMsg( 'aboutpage' )->inContentLanguage()->parse() );
					$url = $title->getFullURL();
				}
				echo Html::element( 'a', [ 'href' => $url ] );
				?>
			</div>
			<div id="bottom-nav">
				<?php
				$this->renderPortals( $this->data['sidebar'] );
				?>
			</div>
		</div>
	</div>
	<div class="visualClear"></div>
</div>
<?php
	} // end of execute() method

	/*************************************************************************************************/

	/**
	 * Print arbitrary block of navigation
	 * Message parsing is limited to first 4 lines only for this skin.
	 *
	 * @param string $linksMessage
	 * @param string $blockId
	 */
	private function renderNavigation( $linksMessage, $blockId ) {
		$message = trim( $this->getMsg( $linksMessage )->text() );
		$lines = array_slice( explode( "\n", $message ), 0, 4 );
		$links = [];
		foreach ( $lines as $line ) {
			# ignore empty lines
			if ( strlen( $line ) == 0 ) {
				continue;
			}
			$links[] = $this->parseItem( $line );
		}

		// @phan-suppress-next-line SecurityCheck-XSS
		$this->customBox( $blockId, $links );
	}

	/**
	 * Extract the link text and destination (href) from a MediaWiki message
	 * and return them as an array.
	 */
	private function parseItem( $line ) {
		$line_temp = explode( '|', trim( $line, '* ' ), 2 );
		if ( count( $line_temp ) > 1 ) {
			$line = $line_temp[1];
			$link = $this->getMsg( $line_temp[0] )->inContentLanguage()->text();
		} else {
			$line = $line_temp[0];
			$link = $line_temp[0];
		}

		// Determine what to show as the human-readable link description
		if ( $this->getMsg( $line )->isDisabled() ) {
			// It's *not* the name of a MediaWiki message, so display it as-is
			$text = $line;
		} else {
			// Guess what -- it /is/ a MediaWiki message!
			$text = $this->getMsg( $line )->text();
		}

		$href = '#';
		if ( $link != null ) {
			if ( $this->getMsg( $line_temp[0] )->isDisabled() ) {
				$link = $line_temp[0];
			}

			$urlProtocols = MediaWikiServices::getInstance()->getUrlUtils()->validProtocols();
			if ( preg_match( '/^(?:' . $urlProtocols . ')/', $link ) ) {
				$href = $link;
			} else {
				$title = Title::newFromText( $link );
				if ( $title ) {
					$title = $title->fixSpecialName();
					$href = $title->getLocalURL();
				}
			}
		}

		return [
			'text' => $text,
			'href' => $href
		];
	}

	/**
	 * @param array $sidebar
	 */
	protected function renderPortals( $sidebar ) {
		$sidebar['SEARCH'] = false;
		$sidebar['TOOLBOX'] = false;
		$sidebar['LANGUAGES'] = false;

		foreach ( $sidebar as $boxName => $content ) {
			if ( $content === false ) {
				continue;
			}

			$this->customBox( $boxName, $content );
		}
	}

	function searchBox() {
	?>
		<div id="p-search" class="portlet" role="search">
			<form action="<?php $this->text( 'wgScript' ) ?>" id="searchform">
			<div id="simpleSearch">
				<?php echo $this->makeSearchInput( [ 'id' => 'searchInput', 'type' => 'text' ] ); ?>
				<?php echo $this->makeSearchButton( 'go', [
					'id' => 'searchGoButton',
					'class' => 'searchButton',
					'value' => $this->getMsg( 'searcharticle' )->text()
				] );
				# echo $this->makeSearchButton( 'fulltext', [ 'id' => 'mw-searchButton', 'class' => 'searchButton' ] );
				?>
				<input type='hidden' name="title" value="<?php $this->text( 'searchtitle' ) ?>"/>
			</div>
		</form>
		</div>
	<?php
	}

	/**
	 * Prints the cactions bar.
	 * Shared between Monobook and Modern and stolen for mask
	 */
	function cactions() {
		$skin = $this->getSkin();
		$title = $skin->getTitle();
		$linkRenderer = MediaWikiServices::getInstance()->getLinkRenderer();
	?>
		<div id="p-cactions" class="portlet" role="navigation">
			<div class="pBody">
				<ul>
				<?php
					foreach ( $this->getContentActionsClassic() as $key => $tab ) {
						echo '
					' . $this->makeListItem( $key, $tab );
					}

					// what links here
					if ( $skin->getOutput()->isArticleRelated() ) {
						$wlhTitle = SpecialPage::getTitleFor( 'Whatlinkshere', $title );
						$wlhLink = $linkRenderer->makeLink( $wlhTitle, $this->getMsg( 'mask-whatlinkshere' )->text() ); ?>
						<li id="ca-links"><?php echo $wlhLink; ?></li>
						<?php
					}
					// purge
					$link = $linkRenderer->makeLink( $title, $this->getMsg( 'mask-refresh' )->text(), [], [ 'action' => 'purge' ] ); ?>
					<li id="ca-purge"><?php echo $link; ?></li>
				</ul>
			</div>
		</div>
	<?php
	}

	/*************************************************************************************************/
	/**
	 * @param string $bar
	 * @param array|string $cont
	 */
	function customBox( $bar, $cont ) {
		$portletAttribs = [
			'class' => 'generated-sidebar portlet',
			'id' => Sanitizer::escapeIdForAttribute( "p-$bar" ),
			'role' => 'navigation'
		];
		$tooltip = Linker::titleAttrib( "p-$bar" );
		if ( $tooltip !== false ) {
			$portletAttribs['title'] = $tooltip;
		}
		echo '	' . Html::openElement( 'div', $portletAttribs );
		$msgObj = $this->getMsg( $bar );
	?>

		<h3><?php echo htmlspecialchars( $msgObj->exists() ? $msgObj->text() : $bar ); ?></h3>
		<div class="pBody">
			<?php if ( is_array( $cont ) ) { ?>
			<ul>
			<?php
				foreach ( $cont as $key => $val ) {
					echo $this->makeListItem( $key, $val );
				}
			?>
			</ul>
			<?php
		} else {
			# allow raw HTML block to be defined by extensions
			echo $cont;
		}
		?>
		</div>
	</div>
	<?php
	}

	/*************************************************************************************************/
	/**
	 * Get URL to the logo image, either a custom one ([[File:Mask skin coin.png]])
	 * or a "sane default" if a custom logo doesn't exist.
	 *
	 * @return string Logo image URL
	 */
	function getLogoURL() {
		global $wgStylePath;

		$s = '';
		// If there is a custom logo, display it; otherwise show the skin's
		// default logo image
		$logo = MediaWikiServices::getInstance()->getRepoGroup()->findFile( 'Mask_skin_coin.png' );
		if ( is_object( $logo ) ) {
			$s .= $logo->getUrl();
		} else {
			$s .= $wgStylePath . '/Mask/resources/images/skull-coin.png';
		}

		return $s;
	}
} // end of class
