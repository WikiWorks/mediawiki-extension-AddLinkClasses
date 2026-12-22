<?php
/**
 * AddLinkClasses extension - Adds class attributes to links based on their category
 *
 * @package MediaWiki
 * @subpackage Extensions
 * @author [http://www.mediawiki.org/wiki/User:Nad User:Nad] for Dave Booker (RAC bid 1239559)
 * @licence GNU General Public Licence 2.0 or later
 * 
 */
if ( !defined( 'MEDIAWIKI' ) ) die( 'Not an entry point.' );

use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

define( 'ADDLINKCLASSES_VERSION', '2.1.1, 2025-04-27' );

$wgAddLinkClassesPattern = false;

$wgExtensionFunctions[] = 'efSetupAddLinkClasses';
$wgExtensionCredits['other'][] = array(
	'name'        => 'AddLinkClasses',
	'author'      => '[http://www.mediawiki.org/wiki/User:Nad User:Nad]',
	'description' => 'Adds class attributes to links based on their category',
	'url'         => 'http://www.rentacoder.com/RentACoder/misc/BidRequests/ShowBidRequest.asp?lngBidRequestId=1239559',
	'version'     => ADDLINKCLASSES_VERSION
);

class AddLinkClasses {

	function __construct() {
		$hookContainer = MediaWikiServices::getInstance()->getHookContainer();
		$hookContainer->register( 'HtmlPageLinkRendererEnd', [ $this, 'onHtmlPageLinkRendererEnd' ] );
		$hookContainer->register( 'OutputPageBeforeHTML', [ $this, 'onOutputPageBeforeHTML' ] );
	}

	function onHtmlPageLinkRendererEnd( $linkRenderer, $target, $isKnown, &$text, &$attribs, &$ret ) {
		$title = Title::newFromLinkTarget( $target );
		if( $isKnown && $title->exists() ) {

			// Add cat classes if any
			$classes = $this->getCategoryClasses( $title );
			if( $classes !== '' ) {
				$attribs['class'] = array_key_exists( 'class', $attribs ) ? $attribs['class'] . " $classes" : $classes;
			}

			// If a pattern has been set apply it to the text
			if ( $text instanceof HtmlArmor ) {
				$text = new HtmlArmor( $this->applyPattern( HtmlArmor::getHtml( $text ) ) );
			} else {
				$text = $this->applyPattern( $text );
			}
		}

		return true;
	}

	// Parsoid builds wikilinks without the link renderer, so its page HTML is rewritten here
	function onOutputPageBeforeHTML( $out, &$text ) {
		$linkPattern = '#<a\b([^>]*\brel="mw:WikiLink"[^>]*)>(.*?)</a>#s';
		if ( strpos( $text, 'rel="mw:WikiLink"' ) === false
			|| !preg_match_all( $linkPattern, $text, $links, PREG_SET_ORDER )
		) {
			return true;
		}

		$titles = array();
		$batch = MediaWikiServices::getInstance()->getLinkBatchFactory()->newLinkBatch();
		foreach ( $links as $link ) {
			$title = $this->getParsoidLinkTitle( $link[1] );
			if ( $title ) {
				$titles[$title->getPrefixedDBkey()] = $title;
				$batch->addObj( $title );
			}
		}
		$batch->execute();

		$classCache = array();
		$text = preg_replace_callback( $linkPattern, function ( $m ) use ( &$classCache ) {
			$title = $this->getParsoidLinkTitle( $m[1] );
			if ( !$title || !$title->exists() ) {
				return $m[0];
			}
			$key = $title->getPrefixedDBkey();
			if ( !array_key_exists( $key, $classCache ) ) {
				$classCache[$key] = $this->getCategoryClasses( $title );
			}
			$attribs = $m[1];
			if ( $classCache[$key] !== '' ) {
				if ( preg_match( '/\bclass="([^"]*)"/', $attribs ) ) {
					$attribs = preg_replace( '/\bclass="([^"]*)"/', 'class="$1 ' . $classCache[$key] . '"', $attribs, 1 );
				} else {
					$attribs .= ' class="' . $classCache[$key] . '"';
				}
			}
			return '<a' . $attribs . '>' . $this->applyPattern( $m[2] ) . '</a>';
		}, $text );

		return true;
	}

	// The link's target from its title attribute, or null for red links and links without one
	function getParsoidLinkTitle( $attribs ) {
		if ( preg_match( '/\bclass="([^"]*)"/', $attribs, $class ) && preg_match( '/(^|\s)new(\s|$)/', $class[1] ) ) {
			return null;
		}
		if ( !preg_match( '/\btitle="([^"]*)"/', $attribs, $m ) ) {
			return null;
		}
		return Title::newFromText( html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5 ) );
	}

	function getCategoryClasses( $title ) {
		// Keys are "Category:Name", with the category name as a DB key
		$cats = array();
		foreach ( array_keys( $title->getParentCategories() ) as $cat ) {
			$name = substr( $cat, strpos( $cat, ':' ) + 1 );
			$cats[] = 'cat-' . preg_replace( '|\W|', '', strtolower( $name ) );
		}
		return join( ' ', $cats );
	}

	function applyPattern( $text ) {
		global $wgAddLinkClassesPattern;
		if( is_array( $wgAddLinkClassesPattern ) ) {
			return preg_replace_callback( $wgAddLinkClassesPattern[0], $wgAddLinkClassesPattern[1], $text );
		}
		return $text;
	}

}

function efSetupAddLinkClasses() {
	global $egAddLinkClasses;
	$egAddLinkClasses = new AddLinkClasses();
}


