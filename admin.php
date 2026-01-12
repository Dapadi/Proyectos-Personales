<?php
session_start();

// ==========================================
// CONFIGURACIÓN (Cambia la contraseña aquí)
// ==========================================
$password_secreta = "basilica2025"; 
$archivo_json = 'noticias.json';
$carpeta_imagenes = 'uploads/';

// ==========================================
// LÓGICA DEL SISTEMA (No tocar)
// ==========================================

// 1. Crear archivo de datos si no existe
if (!file_exists($archivo_json)) {
    file_put_contents($archivo_json, '[]');
}

// 2. Crear carpeta de imágenes si no existe
if (!file_exists($carpeta_imagenes)) {
    mkdir($carpeta_imagenes, 0777, true);
}

// 3. Control de Login
if (isset($_POST['login'])) {
    if ($_POST['password'] === $password_secreta) {
        $_SESSION['logueado'] = true;
    } else {
        $error = "Contraseña incorrecta";
    }
}

// 4. Control de Logout (Salir)
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// 5. Si NO está logueado, mostrar pantalla de acceso
if (!isset($_SESSION['logueado'])) {
?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Acceso Privado - Basílica de Aspe</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-100 h-screen flex items-center justify-center p-6">
        <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-md border-t-4 border-[#B91C1C]">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Administración</h2>
                <p class="text-sm text-gray-500">Basílica Ntra. Sra. del Socorro</p>
            </div>
            <?php if(isset($error)) echo "<div class='bg-red-100 text-red-700 p-3 rounded mb-4 text-sm text-center'>$error</div>"; ?>
            <form method="post">
                <input type="password" name="password" placeholder="Contraseña" class="border p-3 w-full mb-4 rounded focus:outline-none focus:ring-2 focus:ring-[#B91C1C]">
                <button type="submit" name="login" class="bg-[#B91C1C] text-white w-full py-3 rounded font-bold hover:bg-red-800 transition">Entrar</button>
            </form>
        </div>
    </body>
    </html>
<?php
    exit; // Detenemos la carga aquí si no hay login
}

// 6. Lógica para GUARDAR una noticia nueva
if (isset($_POST['publicar'])) {
    $titulo = $_POST['titulo'];
    $fecha = $_POST['fecha'];
    $texto = $_POST['texto']; 
    $imagenes_subidas = [];

    // Procesar imágenes seleccionadas
    if (isset($_FILES['imagenes'])) {
        $total = count($_FILES['imagenes']['name']);
        for ($i = 0; $i < $total; $i++) {
            $tmpFilePath = $_FILES['imagenes']['tmp_name'][$i];
            
            // Verificamos que haya un archivo
            if ($tmpFilePath != "") {
                // Limpiamos el nombre para evitar errores (quita acentos y símbolos raros)
                $nombre_original = $_FILES['imagenes']['name'][$i];
                $nombre_limpio = preg_replace("/[^a-zA-Z0-9.]/", "", $nombre_original);
                
                // Añadimos la hora para que el nombre sea único
                $nombre_archivo = time() . "_" . $nombre_limpio;
                $ruta_destino = $carpeta_imagenes . $nombre_archivo;
                
                // Intentamos mover la foto a la carpeta
                if(move_uploaded_file($tmpFilePath, $ruta_destino)) {
                    $imagenes_subidas[] = $ruta_destino;
                }
            }
        }
    }

    // Leemos el JSON actual, añadimos la noticia y guardamos
    $json_data = file_get_contents($archivo_json);
    $noticias = json_decode($json_data, true);

    $nueva_noticia = [
        'id' => time(),
        'fecha' => $fecha,
        'titulo' => $titulo,
        'texto' => $texto,
        'imagenes' => $imagenes_subidas
    ];

    // Array_unshift pone la noticia al principio de la lista (la más nueva primero)
    array_unshift($noticias, $nueva_noticia);
    
    file_put_contents($archivo_json, json_encode($noticias, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $mensaje = "¡Noticia publicada correctamente!";
}

// 7. Lógica para BORRAR una noticia
if (isset($_GET['borrar'])) {
    $id_borrar = $_GET['borrar'];
    $json_data = file_get_contents($archivo_json);
    $noticias = json_decode($json_data, true);
    
    // (Opcional) Borrar los archivos de imagen del servidor para limpiar espacio
    foreach ($noticias as $n) {
        if ($n['id'] == $id_borrar && !empty($n['imagenes'])) {
            foreach($n['imagenes'] as $img) {
                if(file_exists($img)) unlink($img);
            }
        }
    }

    // Filtrar la lista quitando la noticia seleccionada
    $noticias = array_filter($noticias, function($n) use ($id_borrar) {
        return $n['id'] != $id_borrar;
    });
    
    // Guardar los cambios
    file_put_contents($archivo_json, json_encode(array_values($noticias), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header("Location: admin.php"); // Recargar página
    exit;
}

// Cargar noticias para mostrarlas en la lista de abajo
$noticias = json_decode(file_get_contents($archivo_json), true);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor de Noticias - Basílica Aspe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 font-sans pb-20">
    
    <nav class="bg-white shadow px-6 py-4 flex justify-between items-center mb-8 sticky top-0 z-50">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold text-[#B91C1C] font-serif">Gestor Parroquial</h1>
        </div>
        <div class="flex gap-4">
            <a href="index.html" target="_blank" class="text-gray-600 hover:text-[#B91C1C] text-sm flex items-center gap-1 font-bold">
                Ver Web Pública
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
            </a>
            <a href="?logout" class="text-red-600 font-bold text-sm bg-red-50 px-3 py-1 rounded hover:bg-red-100 border border-red-200">
                Cerrar Sesión
            </a>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-6">

        <?php if(isset($mensaje)): ?>
            <div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 text-center shadow animate-bounce'>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white p-8 rounded-xl shadow-lg border-t-4 border-[#F59E0B] mb-12">
            <h2 class="text-2xl font-serif font-bold text-gray-800 mb-6 flex items-center gap-2">
                <svg class="w-6 h-6 text-[#F59E0B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                Redactar Nueva Noticia
            </h2>
            
            <form method="post" enctype="multipart/form-data" class="space-y-6">
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-gray-700 font-bold mb-2 text-sm uppercase tracking-wide">Título</label>
                        <input type="text" name="titulo" required class="w-full border border-gray-300 p-3 rounded focus:outline-none focus:border-[#B91C1C] transition" placeholder="Ej: Horario de Semana Santa">
                    </div>
                    <div>
                        <label class="block text-gray-700 font-bold mb-2 text-sm uppercase tracking-wide">Fecha</label>
                        <input type="date" name="fecha" value="<?php echo date('Y-m-d'); ?>" required class="w-full border border-gray-300 p-3 rounded focus:outline-none focus:border-[#B91C1C]">
                    </div>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-bold mb-2 text-sm uppercase tracking-wide">Texto de la noticia</label>
                    <textarea name="texto" rows="5" required class="w-full border border-gray-300 p-3 rounded focus:outline-none focus:border-[#B91C1C]" placeholder="Escribe aquí el contenido..."></textarea>
                </div>

                <div class="bg-gray-50 p-5 rounded border border-gray-300">
                    <label class="block text-gray-700 font-bold mb-2 text-sm uppercase tracking-wide flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Seleccionar Fotos
                    </label>
                    
                    <input type="file" name="imagenes[]" multiple accept="image/*" class="block w-full text-sm text-gray-500
                        file:mr-4 file:py-2 file:px-4
                        file:rounded-full file:border-0
                        file:text-sm file:font-semibold
                        file:bg-red-50 file:text-[#B91C1C]
                        hover:file:bg-red-100
                    "/>
                    
                    <p class="text-xs text-gray-500 mt-2 ml-1">
                        Consejo: Para seleccionar varias fotos a la vez, mantén pulsada la tecla <strong>Ctrl</strong> (en Windows) o <strong>Cmd</strong> (en Mac) mientras haces clic en las fotos.
                    </p>
                </div>

                <button type="submit" name="publicar" class="w-full bg-[#B91C1C] text-white p-4 rounded-lg font-bold text-lg hover:bg-red-800 shadow-lg transform hover:-translate-y-1 transition duration-300">
                    Publicar en la Web
                </button>
            </form>
        </div>

        <h3 class="text-xl font-serif font-bold text-gray-800 mb-6 border-b pb-2">Noticias Publicadas Anteriormente</h3>
        <div class="space-y-4">
            <?php if(empty($noticias)): ?>
                <div class="text-center py-10 bg-white rounded shadow-sm border border-gray-200">
                    <p class="text-gray-400 mb-2">No hay noticias publicadas todavía.</p>
                    <p class="text-sm text-gray-500">¡Usa el formulario de arriba para crear la primera!</p>
                </div>
            <?php else: ?>
                <?php foreach($noticias as $noticia): ?>
                    <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100 flex flex-col md:flex-row gap-4 items-start md:items-center hover:shadow-md transition">
                        
                        <?php if(!empty($noticia['imagenes'])): ?>
                            <img src="<?php echo $noticia['imagenes'][0]; ?>" class="w-24 h-24 object-cover rounded-lg border border-gray-200">
                        <?php else: ?>
                            <div class="w-24 h-24 bg-gray-100 rounded-lg flex items-center justify-center text-gray-300 border border-gray-200">
                                <span class="text-xs">Sin foto</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-bold text-white bg-[#F59E0B] px-2 py-0.5 rounded"><?php echo date("d/m/Y", strtotime($noticia['fecha'])); ?></span>
                            </div>
                            <h4 class="font-bold text-lg leading-tight mb-2 text-gray-800"><?php echo $noticia['titulo']; ?></h4>
                            <p class="text-sm text-gray-500 truncate max-w-lg"><?php echo strip_tags($noticia['texto']); ?></p>
                        </div>
                        
                        <a href="?borrar=<?php echo $noticia['id']; ?>" onclick="return confirm('ATENCIÓN: ¿Estás seguro de que quieres borrar esta noticia?')" class="text-red-500 hover:text-white hover:bg-red-600 border border-red-200 hover:border-transparent px-4 py-2 rounded transition text-sm font-semibold flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Borrar
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>