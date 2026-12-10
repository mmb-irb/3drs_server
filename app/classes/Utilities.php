<?php
namespace App\Classes;
use App\Models\Model;

// TODO: create new classes/ folder with utilities

class Utilities extends Model {

	protected $tablePDB = 'PDB_Entry';

	protected $mime_types = array(
		"none" => "text/plain",
		"log" => "text/plain",
		"txt" => "text/plain",
		"err" => "text/plain",
		"out" => "text/plain",
		"csv" => "text/plain",
		"gff" => "text/plain",
		"gff3"=> "text/plain",
		"wig" => "text/plain",
		"bed" => "text/plain",
		"bedgraph"=> "text/plain",
		"sh"  => "text/plain",
		"pdb" => "text/plain",
		"crd" => "chemical/x-pdb",
		"xyz" => "chemical/x-xyz",
		"cube" => "text/plain",
		"xvg" => "text/plain",
		"yml" => "text/yaml",
		"yaml" => "text/yaml",
		"cpt" => "application/octet-stream",
		"edr" => "application/octet-stream",
		"tpr" => "application/octet-stream",
		"cdf" => "application/octet-stream",
		"xtc" => "application/octet-stream",
		"trr" => "application/octet-stream",
		"gro" => "application/octet-stream",
		"dcd" => "application/octet-stream",
		"exe" => "application/octet-stream",
		"gtar"=> "application/octet-stream",
		"bam" => "application/octet-stream",
		"sam" => "application/octet-stream",
		"tar" => "application/x-tar",
		"gz"  => "application/gzip",
		"tgz" => "application/application/x-gzip",
		"z"   => "application/octet-stream",
		"rar" => "application/octet-stream",
		"bz2" => "application/x-gzip",
		"zip" => "application/zip",
		"h"   => "text/plain",
		"htm" => "text/html",
		"html"=> "text/html",
		"gif" => "image/gif",
		"bmp" => "image/bmp",
		"ico" => "image/x-icon",
		"jfif"=> "image/pipeg",
		"jpe" => "image/jpeg",
		"jpeg"=> "image/jpeg",
		"jpg" => "image/jpeg",
		"rgb" => "image/x-rgb",
		"svg" => "image/svg+xml",
		"json" => "application/json",
		"png" => "image/png",
		"tif" => "image/tiff",
		"tiff"=> "image/tiff",
		"ps"  => "application/postscript",
		"eps" => "application/postscript",
		"js"  => "application/x-javascript",
		"pdf" => "application/pdf",
		"doc" => "application/msword",
		"xls" => "application/vnd.ms-excel",
		"ppt" => "application/vnd.ms-powerpoint",
		"tsv" => "text/tab-separated-values");

	public function getCURLData($url) {

		$ch = curl_init();
		$timeout = 5;
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
		$data = curl_exec($ch);
		curl_close($ch);

		return $data;

	}

	// change function name
	public function getPDBList($str) {

		/*$pdbs = $this->dbPDB->getDocuments($this->tablePDB, ['_id' => ['$regex' => strtoupper($str)]], ['projection' => ['_id'=>1]]);

		$aux = array();
 	 	foreach ($pdbs as $arr) {
		  foreach ($arr as $k) array_push($aux, $k);
 		}

		if(is_array($aux[0])) {
			$seeker = $aux[0];
			$len = count($aux[0]);
		}else {
			$seeker = $aux;
			$len = count($aux);
		}

		return $seeker;*/

		$url = sprintf($this->global['pdbapi'], "?fields=_id");

		// Fetch data from URL
		$data = file_get_contents($url);

		if (empty($data)) {
			return [];
		}

		// Parse the plain text response
		$lines = explode("\n", $data);
		$results = array();
		
		// Convert search string to uppercase for case-insensitive matching
		$searchStr = strtoupper($str);
		
		foreach ($lines as $line) {
			$line = trim($line);
			
			// Skip empty lines and comment lines (starting with #)
			if (empty($line) || strpos($line, '#') === 0) {
				continue;
			}
			
			// Extract the PDB ID (first column before tab)
			$parts = explode("\t", $line);
			$pdbId = trim($parts[0]);
			
			// Check if the PDB ID contains the search string
			if (!empty($pdbId) && strpos(strtoupper($pdbId), $searchStr) !== false) {
				array_push($results, $pdbId);
			}
		}

		// Sort results alphabetically
		sort($results);

		return $results;

	}

	public function sanitizeFileName($fn) {

		$filename = preg_replace("/([^\w\d\-_.])/", "", $fn);
		$filename = preg_replace("/([\.]{2,})/", "", $filename);

		return $filename;

	}

	public function checkURL($url) {
		$handle = curl_init($url);
		curl_setopt($handle,  CURLOPT_RETURNTRANSFER, TRUE);

		/* Get the HTML or whatever is linked in $url. */
		$response = curl_exec($handle);

		$out = true;

		/* Check for 404 (file not found). */
		$httpCode = curl_getinfo($handle, CURLINFO_HTTP_CODE);
		if($httpCode == 404) {
			$out = false;
		}

		curl_close($handle);

		return $out;
	}

	public function newDate() {
		$d = new \DateTime();
		$d->setTimezone(new \DateTimeZone('Europe/Andorra'));
		return $d;
	}
	
	public function newExpDate() {
		$d = new \DateTime();
		$d->add(new \DateInterval('P'.$this->global['expiration'].'D'));
		$d->setTimezone(new \DateTimeZone('Europe/Andorra'));
		return $d;
	}

	public function getContentType($type) {

		if(!isset($this->mime_types[$type])) return "text/plain";
		else return $this->mime_types[$type];

	}

	public function generateShortURL($len) {
		$hex = md5(str_shuffle("a7B0CDef6gH2iJK4L5m3noPQrSt1uVW89xyZ") . uniqid("", true));

		$pack = pack('H*', $hex);

		$uid = base64_encode($pack);        // max 22 chars

		$uid = preg_replace("/[^A-Za-z0-9]/", "", $uid);    // mixed case

		if ($len<4) $len=4;
    	if ($len>128) $len=128;

		while (strlen($uid)<$len) $uid = $uid . $this->generateShortURL(22);     // append until length achieved

		return substr($uid, 0, $len);
	}

	// Captions are shown as HTML, so keep only the formatting the caption editor makes (paragraphs, bold,
	// italic, underline, links, text colours). The result is written out again from scratch, with every
	// text and attribute escaped: scripts, event handlers or any other markup can't get through.
	public function sanitizeHTML($html) {

		$doc = new \DOMDocument();
		$errors = libxml_use_internal_errors(true);
		$doc->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($errors);

		$body = $doc->getElementsByTagName('body')->item(0);
		return $body ? $this->sanitizeNodes($body->childNodes) : '';

	}

	private function sanitizeNodes($nodes) {

		// tags kept, and tags removed together with their content; any other tag is removed but its text is kept
		$allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'a', 'sub', 'sup', 'ol', 'ul', 'li', 'blockquote', 'code', 'pre'];
		$dropped = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'noscript', 'noembed', 'noframes', 'template', 'textarea', 'select', 'option', 'title', 'xmp', 'plaintext', 'svg', 'math', 'head', 'meta', 'link', 'base'];

		$out = '';
		foreach ($nodes as $node) {
			if($node instanceof \DOMText) {
				$out .= str_replace("\u{00A0}", '&nbsp;', htmlspecialchars($node->nodeValue, ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'));
			} elseif($node instanceof \DOMElement) {
				$tag = strtolower($node->nodeName);
				if(in_array($tag, $dropped, true)) continue;
				$inner = $this->sanitizeNodes($node->childNodes);
				if(!in_array($tag, $allowed, true)) {
					$out .= $inner;
					continue;
				}
				$attrs = '';
				foreach ($node->attributes as $attr) {
					$name = strtolower($attr->name);
					if($this->allowedAttribute($tag, $name, $attr->value))
						$attrs .= ' '.$name.'="'.htmlspecialchars($attr->value, ENT_COMPAT | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8').'"';
				}
				$out .= $tag === 'br' ? '<br'.$attrs.'>' : '<'.$tag.$attrs.'>'.$inner.'</'.$tag.'>';
			}
			// comments and anything else are left out
		}
		return $out;

	}

	private function allowedAttribute($tag, $name, $value) {

		switch ($name) {
			case 'href':
				// web, mail and phone links, or links without a scheme; browsers ignore spaces and
				// control characters in a scheme ("java script:"), so they are removed before checking it
				$url = preg_replace('/[\x00-\x20\x7F]+/', '', $value);
				return $tag === 'a' && (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m) || in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true));
			case 'target':
				return $tag === 'a' && $value === '_blank';
			case 'rel':
				return $tag === 'a' && preg_match('/^[a-z ]*$/D', $value);
			case 'style':
				// only text colours, which pasted text keeps
				foreach (array_filter(array_map('trim', explode(';', $value)), 'strlen') as $declaration) {
					if(!preg_match('/^(color|background-color)\s*:\s*(#[0-9a-f]{3,8}|rgba?\(\s*[0-9.]+%?\s*(,\s*[0-9.]+%?\s*){2,3}\)|[a-z]{3,20})$/iD', $declaration)) return false;
				}
				return true;
			default:
				return false;
		}

	}

}

