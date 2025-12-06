<?php

    if(!extension_loaded("MapScript")){
        dl('php_mapscript.'.PHP_SHLIB_SUFFIX);
    }

    $mapObject = ms_newMapObj("colombia.map");

    $image_x = $_POST['image_x'];
    $image_y = $_POST['image_y'];

    $map_pt = click2map($image_x, $image_y);


    //Crear los puntos
    $pt=ms_newPointObj();
    $pt->setXY($map_pt[0], $map_pt[1]);

    $server = "localhost"; //127.0.0.1
    $user ="postgres";
    $password = "12345";
    $database = "prueba";
    $port = "5432"; // Puerto 
    
    $connection = pg_connect("host={$server} port={$port} dbname={$database} user={$user} password={$password}");

    if (!$connection){
        die(pg_last_error($connection)); 
    }else{
        //echo "Conexion Exitosa";
    }

    $sql_validate = "SELECT 1 FROM puntos WHERE ST_Equals(geom, ST_SetSRID(ST_Point($map_pt[0], $map_pt[1]), 4326))";

    $query = pg_query($connection, $sql_validate);

    if(pg_num_rows($query) > 1){
        die("El punto ya existe");    

    }elseif($map_pt[0] != -88 && $map_pt[1] != 16){
        $sql = "INSERT INTO puntos (nombre, geom) VALUES ('$image_x $image_y PUNTO', ST_SetSRID(ST_GeomFromText('POINT($map_pt[0] $map_pt[1])'), 4326))";

        $query = pg_query($connection, $sql);

        if (!$query) {
            die("Error al insertar: " . pg_last_error($connection));
        } else {
            echo "Punto insertado correctamente";
        }
    }
    

    $mapImage = $mapObject->draw();
    $urlImage = $mapImage->saveWebImage();
    
    function click2map($click_x, $click_y){

        global $mapObject;
        $e = $mapObject->extent;
        $x_pct = ($click_x / $mapObject->width);
        $y_pct = 1-($click_y / $mapObject->height);

        $x_map = $e->minx +(($e->maxx-$e->minx)*$x_pct);
        $y_map = $e->miny +(($e->maxy-$e->miny)*$y_pct);

        return array($x_map, $y_map);

    }

?>


<html>
    <head>
        <title>Registrar puntos BD</title>
    </head>

    <body>
        
        <form action="coordenadas.php" method="post">
            <input type="image" name="image" src="<?php echo $urlImage ?>" alt="" border=1>
        </form>

        <p>
            <b>Coordenadas en pixeles:</b> <?php echo $_POST['image_x']." . ".$_POST['image_y']; ?>
            <br>
            <b>Coordenadas mapa:</b> <?php echo $map_pt[0]." . ".$map_pt[1]; ?>
        </p>
    </body>

</html>