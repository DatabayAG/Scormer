<?php

/**
* Scormer repository object plugin
* Documentation: http://www.ilias.de/docu/ilias.php?ref_id=42&from_page=29964&cmd=layout&cmdClass=illmpresentationgui&cmdNode=e&baseClass=ilLMPresentationGUI&obj_id=29962
*
* @author Aresch Yavari <ay@databay.de>
* @version $Id$
*
*/
class ilScormerPlugin extends ilRepositoryObjectPlugin
{
	protected function uninstallCustom(): void {
	}
	
	function getPluginName(): string
	{
		return "Scormer";
	}

	/**
	 * Liefert die Plugin-Version aus plugin.php (einzige Versionsquelle).
	 * Der Wert wird direkt aus der Datei gelesen, da die Konstante xsco_version
	 * nur beim Einlesen von plugin.php durch ILIAS gesetzt wird.
	 */
	public static function getPluginVersion(): string
	{
		static $version = null;
		if ($version !== null) {
			return $version;
		}

		$version = '';
		if (defined('xsco_version')) {
			$version = (string) constant('xsco_version');
		} else {
			$source = @file_get_contents(dirname(__DIR__) . '/plugin.php');
			if (is_string($source)
				&& preg_match('/define\(\s*[\'"]xsco_version[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $source, $m) === 1) {
				$version = $m[1];
			}
		}

		return $version;
	}

	/**
	 * Version der ILIAS-Installation (z. B. "9.5"), wird an Scormer uebermittelt.
	 */
	public static function getIliasVersion(): string
	{
		foreach (['ILIAS_VERSION_NUMERIC', 'ILIAS_VERSION'] as $constant) {
			if (defined($constant)) {
				$value = trim((string) constant($constant));
				if ($value !== '') {
					return $value;
				}
			}
		}

		return '';
	}
}
?>
