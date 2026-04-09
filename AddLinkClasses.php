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
		global $wgHooks;
		$wgHooks['HtmlPageLinkRendererEnd'][] = $this;
	}

	function onHtmlPageLinkRendererEnd( $linkRenderer, $target, $isKnown, &$text, &$attribs, &$ret ) {
		global $wgAddLinkClassesPattern;
		$title = Title::newFromLinkTarget( $target );
		if( $isKnown && $title->exists() ) {

			// Get cats
			$cats = array();
			$dbr  = wfGetDB( DB_REPLICA );
			//$cl   = $dbr->tableName( 'categorylinks' );
			$cl   = 'categorylinks';
			$id   = $title->getArticleID();
			$res  = $dbr->select( $cl, 'cl_to', "cl_from = $id", __METHOD__, array( 'ORDER BY' => 'cl_sortkey' ) );
			foreach ( $res as $row ) {
				$cats[] = 'cat-' . preg_replace( '|\W|', '', strtolower( $row->cl_to ) );
			}

			// Add cat classes if any
			if( count( $cats ) > 0 ) {
				$classes = join( ' ', $cats );
				$attribs['class'] = array_key_exists( 'class', $attribs ) ? $attribs['class'] . " $classes" : $classes;
			}

			// If a pattern has been set apply it to the text
			if( is_array( $wgAddLinkClassesPattern ) ) {
				if ( $text instanceof HtmlArmor ) {
					$text = new HtmlArmor( preg_replace_callback( $wgAddLinkClassesPattern[0], $wgAddLinkClassesPattern[1] , HtmlArmor::getHtml( $text ) ) );
				} else {
					$text = preg_replace_callback( $wgAddLinkClassesPattern[0], $wgAddLinkClassesPattern[1] , $text );
				}
			}
		}

		return true;
	}

}

function efSetupAddLinkClasses() {
	global $egAddLinkClasses;
	$egAddLinkClasses = new AddLinkClasses();
}


