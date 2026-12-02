<?php
/*
   Copyright 2007, 2020 Nicolás Gudiño

   This file is part of Asternic Call Center Stats.

    Asternic Call Center Stats is free software: you can redistribute it 
    and/or modify it under the terms of the GNU General Public License as 
    published by the Free Software Foundation, either version 3 of the 
    License, or (at your option) any later version.

    Asternic Call Center Stats is distributed in the hope that it will be 
    useful, but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with Asternic Call Center Stats.  If not, see 
    <http://www.gnu.org/licenses/>.
*/

require_once("config.php");
require('fpdf.php');

class PDF extends FPDF
{

function Footer()
{
	global $lang;
	global $language;
    //Go to 1.5 cm from bottom
    $this->SetY(-15);
    //Select Arial italic 8
    $this->SetFont('Arial','I',8);
    //Print centered page number
    $this->Cell(0,10,$lang["$language"]['page'].' '.$this->PageNo(),0,0,'C');
}

function Cover($cover)
{
    $this->SetFont('Arial','',15);
	$this->MultiCell(150,9,$cover);
	$this->Ln();
}

function Header()
{
	global $title;
    //Select Arial bold 15
    $this->SetFont('Arial','B',15);
    //Move to the right
    $this->Cell(85);
    //Framed title
    $this->Cell(30,10,$title,0,0,'C');
    //Line break
    $this->Ln(10);
}

function TableHeader($header,$w)
{
    $this->SetFillColor(255,0,0);
    $this->SetTextColor(255);
    $this->SetDrawColor(128,0,0);
    $this->SetLineWidth(.3);
    $this->SetFont('','B',11);

    for($i=0;$i<count($header);$i++)
        $this->Cell($w[$i],10,$header[$i],1,0,'C',1);
    $this->Ln();
}

//Colored table
function FancyTable($header,$data,$w)
{

	$this->TableHeader($header,$w);

    //Color and font restoration
    $this->SetFillColor(224,235,255);
    $this->SetTextColor(0);
    $this->SetFont('');
    //Data
    $fill=0;
	$supercont=1;
    foreach($data as $row)
    {
		$contador=0;
		foreach($row as $valor) {
        	$this->Cell($w[$contador],6,$valor,'LR',0,'C',$fill);
			$contador++;
		}
        $this->Ln();
        $fill=!$fill;
		if($supercont%40 == 0) {
    		$this->Cell(array_sum($w),0,'','T');
			$this->AddPage();
			$this->TableHeader($header,$w);
    		$this->SetFillColor(224,235,255);
		    $this->SetTextColor(0);
		    $this->SetFont('');
		}
		$supercont++;
    }
    $this->Cell(array_sum($w),0,'','T');
}
}

// Content of a quoted CSV cell. Quotes are doubled, and text that a
// spreadsheet would run as a formula (agent and queue names come from
// queue_log) gets a leading apostrophe. Plain numbers are left alone.
function csv_cell($value)
{
	$value = (string)$value;
	if($value !== '' && !is_numeric($value) && strpbrk($value[0], "=+-@\t\r") !== false) {
		$value = "'".$value;
	}
	return str_replace('"', '""', $value);
}

function export_csv($header,$data)
{
header("Content-Type: application/csv-tab-delimited-table");
header("Content-disposition: attachment; filename=table.csv");
header("X-Content-Type-Options: nosniff");

$linea="";
foreach($header as $valor) {
	$linea.="\"".csv_cell($valor)."\";";
}
$linea=substr($linea,0,-1);

print $linea."\r\n";

foreach($data as $valor) {
	$linea="";
	foreach($valor as $subvalor) {
		$linea.="\"".csv_cell($subvalor)."\",";
	}
	$linea=substr($linea,0,-1);
	print $linea."\r\n";
}
}

// Only data signed by print_exports() in this session is accepted: request
// data must never reach unserialize() unchecked.
$fields = array();
foreach(array('head','rawdata','width','title','cover') as $name) {
    $fields[] = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}
$sig = $_POST['sig'] ?? '';
$key = $_SESSION['export_key'] ?? '';
if(!is_string($sig) || !is_string($key) || $key === '' || !hash_equals(export_signature($fields, $key), $sig)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid or expired export data. Reload the report and try again.');
}
list($header, $data, $width, $title, $cover) = array_map(function($field) {
    // Never instantiate objects, even from signed data
    return unserialize(rawurldecode($field), ['allowed_classes' => false]);
}, $fields);

if(!is_array($header) || !is_array($data) || !is_array($width)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid export data');
}

if(isset($_POST['pdf']) || isset($_POST['pdf_x'])) {
	$pdf=new PDF();
	$pdf->SetFont('Arial','',12);
	$pdf->SetAutoPageBreak(true);
	$pdf->SetLeftMargin(1);
	$pdf->SetRightMargin(1);
	$pdf->AddPage();
	if($cover<>"") {
		$pdf->Cover($cover);
	}
	$pdf->AddPage();
	$pdf->FancyTable($header,$data,$width);
	$pdf->Output();
} else {
	export_csv($header,$data);
}
?>
