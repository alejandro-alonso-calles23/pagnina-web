<?php
  // Librería para crear PDF si suben imagen
  require(__DIR__ . '/libreria/fpdf.php');

  // Librería para leer PDF
  require __DIR__ . '/pdfparser-master/pdfparser-master/vendor/autoload.php';

  use Smalot\PdfParser\Parser;

  // CARPETA DONDE SE GUARDAN ARCHIVOS
  $carpeta = __DIR__ . '/../documentos_subidos/';

  // DATOS DEL ARCHIVO SUBIDO
  $nombreOriginal = $_FILES["archivo"]["name"];
  $tmp = $_FILES["archivo"]["tmp_name"];
  $nombre = "titulo_" . $nombreOriginal;
  $ruta = $carpeta . basename($nombre);

  // EXTENSION DEL ARCHIVO
  $tipo = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
  $permitidos = ["pdf","jpg","jpeg","png"];

  // verificar si el archivo es válido
  if (!in_array($tipo, $permitidos)) {
    echo json_encode(["mensaje" => "Tipo de archivo no permitido"]);
    exit;
  }

  // GUARDAR ARCHIVO EN EL SERVIDOR
  move_uploaded_file($tmp, $ruta);

  // CONVERTIR IMAGEN A PDF (SI ES NECESARIO)
  if ($tipo == "jpg" || $tipo == "jpeg" || $tipo == "png") {
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->Image($ruta, 10, 10, 180);

    $nombrePDF = $carpeta . pathinfo($nombreOriginal, PATHINFO_FILENAME) . ".pdf";
    $pdf->Output("F", $nombrePDF);

    unlink($ruta);
  } else {
    $nombrePDF = $ruta;
  }

  // LEER TEXTO DEL PDF
  $parser = new Parser();
  $pdf = $parser->parseFile($nombrePDF);
  $texto = $pdf->getText();

  // EXTRAER DATOS DEL TEXTO
  // CURP
  preg_match('/[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9]{2}/', $texto, $curp);

  // FOLIO
  preg_match('/Folio[:\s]*([A-Z0-9]+)/i', $texto, $folio);

  // CARRERA
  preg_match('/Ingenier[ií]a\s+en\s+[A-Z\s]+/i', $texto, $carrera);

  // UNIVERSIDAD
  preg_match('/(Tecnol[oó]gico|Universidad)\s+[A-Z\s]+/i', $texto, $universidad);

  // NOMBRE (aproximado)
  preg_match('/[A-ZÁÉÍÓÚÑ]{3,}\s[A-ZÁÉÍÓÚÑ]{3,}\s[A-ZÁÉÍÓÚÑ]{3,}/', $texto, $nombre);

  // FECHA DE EXPEDICIÓN
  preg_match('/(\d{1,2}\s+de\s+[A-Za-z]+\s+de\s+\d{4})/i', $texto, $fecha);

  // LUGAR DE EXPEDICIÓN
  preg_match('/(Estado de México|Ciudad de México|Jalisco|Puebla|Monterrey|Guadalajara)/i', $texto, $lugar);

  // NÚMERO DE REGISTRO
  preg_match('/Registro[:\s]*([A-Z0-9]+)/i', $texto, $registro);

  // PROMEDIO
  preg_match('/Promedio[:\s]*([0-9]+\.[0-9]+)/i', $texto, $promedio);

  // MODALIDAD
  preg_match('/(Escolarizada|Mixta|En línea|Virtual)/i', $texto, $modalidad);

  // RESPUESTA JSON
  $response = [
    "nombre"      => $nombre[0] ?? "No detectado",
    "curp"        => $curp[0] ?? "No detectado",
    "folio"       => $folio[1] ?? "No detectado",
    "carrera"     => $carrera[0] ?? "No detectado",
    "universidad" => $universidad[0] ?? "No detectado",
    "fecha"       => $fecha[0] ?? "No detectado",
    "lugar"       => $lugar[0] ?? "No detectado",
    "registro"    => $registro[1] ?? "No detectado",
    "modalidad"   => $modalidad[0] ?? "No detectado",
    "promedio"    => $promedio[1] ?? "No detectado"
  ];

  // ENVIAR RESPUESTA AL HTML
  header('Content-Type: application/json');
  echo json_encode($response);
?>
