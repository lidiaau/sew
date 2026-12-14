<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión a MySQL */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }

    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = "scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Ejecuta un script SQL (puede contener varias sentencias) contra el servidor */
    private function ejecutarScript(mysqli $conexion, string $nombreScript): void
    {
        $conexion->multi_query($this->leerScriptSQL($nombreScript));
        /* Hay que recorrer todos los resultados para que los errores de las sentencias posteriores lleguen como excepción */
        do {
            $resultado = $conexion->store_result();
            if ($resultado instanceof mysqli_result) {
                $resultado->free();
            }
        } while ($conexion->more_results() && $conexion->next_result());
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, "crearBD-Lavuelta2026.sql");
            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al crear la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, "borrarBD-Lavuelta2026.sql");
            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al borrar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, "reinicializarBD-Lavuelta2026.sql");
            return "Base de datos '{$this->database}' reinicializada: todas las tablas están vacías.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al reinicializar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                /* Se reactivan las claves foráneas antes de cerrar, aunque el script haya fallado a medias */
                try {
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (mysqli_sql_exception $e) {
                    /* la base de datos puede no existir: no hay nada que reactivar */
                }
                $conexion->close();
            }
        }
    }

    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    public function cargarCSV(): string
    {
        $conexion = null;
        $fichero = null;
        $insertadas = 0;
        try {
            $conexion = $this->conectarBaseDatos();
            $consulta = $conexion->prepare($this->leerScriptSQL("insertarEtapa.sql"));

            $fichero = fopen("etapas.csv", "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir el archivo etapas.csv.");
            }

            fgetcsv($fichero, 0, ";", "\"", "\\"); /* la primera línea es la cabecera */
            while (($fila = fgetcsv($fichero, 0, ";", "\"", "\\")) !== false) {
                if (count($fila) < 5) {
                    continue; /* línea vacía */
                }
                $etapa = (int) $fila[0];
                $fecha = $fila[1];
                $salida = $fila[2];
                $llegada = $fila[3];
                $kilometros = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', $fila[4]));

                $consulta->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $consulta->execute();
                $insertadas++;
            }
            $consulta->close();
            return "Cargadas $insertadas etapas desde etapas.csv.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al cargar las etapas: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar las etapas: " . $e->getMessage();
        } finally {
            if (is_resource($fichero)) {
                fclose($fichero);
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $numEquipos = 0;
        $numCorredores = 0;
        try {
            $contenido = file_get_contents("../js/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo ../js/lavuelta.json.");
            }
            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);

            $conexion = $this->conectarBaseDatos();
            $consultaEquipo = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $consultaCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));

            $conexion->begin_transaction();
            foreach ($datos["equipos"] as $indice => $equipo) {
                $idEquipo = $indice + 1; /* el JSON no trae identificador: se numeran en orden */
                $codigo = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];
                $consultaEquipo->bind_param("iss", $idEquipo, $codigo, $nombreEquipo);
                $consultaEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];
                    $consultaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $consultaCorredor->execute();
                    $numCorredores++;
                }
            }
            $conexion->commit();

            $consultaEquipo->close();
            $consultaCorredor->close();
            return "Cargados $numEquipos equipos y $numCorredores corredores desde lavuelta.json.";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar equipos y corredores: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar equipos y corredores: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    public function cargarXML(): string
    {
        $conexion = null;
        $numAbandonos = 0;
        try {
            $contenido = file_get_contents("abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo abandonos.xml.");
            }
            $xml = new SimpleXMLElement($contenido);

            $conexion = $this->conectarBaseDatos();
            $consulta = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));

            $conexion->begin_transaction();
            foreach ($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa["numero"];
                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = (string) $abandono;
                    $consulta->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $consulta->execute();
                    $numAbandonos++;
                }
            }
            $conexion->commit();

            $consulta->close();
            return "Cargados $numAbandonos abandonos desde abandonos.xml.";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar los abandonos: " . $e->getMessage();
        } catch (Exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar los abandonos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $corredores = [];
            $fichero = null;
            try {
                $fichero = fopen("etapa21.csv", "r");
                if ($fichero === false) {
                    throw new Exception("No se pudo abrir el archivo etapa21.csv.");
                }
                fgetcsv($fichero, 0, ";", "\"", "\\"); /* cabecera (con BOM) */
                while (($fila = fgetcsv($fichero, 0, ";", "\"", "\\")) !== false) {
                    if (count($fila) < 8) {
                        continue;
                    }
                    /* Puesto;Corredor;Dorsal;Equipo;Tiempo;Diferencia;Bonificacion;Penalizacion */
                    $corredores[] = new Corredor($fila[0], $fila[1], $fila[2], $fila[3],
                                                 $fila[4], $fila[5], $fila[6], $fila[7]);
                }
            } finally {
                if (is_resource($fichero)) {
                    fclose($fichero);
                }
            }
            return $corredores;
        }

        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(600); /* descargar hasta 21 páginas puede superar el límite por defecto de PHP */
        $conexion = null;
        $insertados = 0;
        try {
            $conexion = $this->conectarBaseDatos();
            $conexion->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));

            /* Dorsales que existen en la tabla corredores (evita violar la clave foránea) */
            $validos = [];
            $resultado = $conexion->query("SELECT dorsal FROM corredores");
            while ($fila = $resultado->fetch_assoc()) {
                $validos[(int) $fila["dorsal"]] = true;
            }
            $resultado->free();
            if (empty($validos)) {
                throw new Exception("No hay corredores en la base de datos: carga primero el JSON.");
            }

            $consulta = $conexion->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql"));

            $conexion->begin_transaction();
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                foreach ($this->descargarDatosEtapa($numEtapa) as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $posicion = ctype_digit($corredor->puesto) ? (int) $corredor->puesto : 0;
                    if ($posicion === 0 || !isset($validos[$dorsal])) {
                        continue; /* etapa sin datos, abandonos o dorsales desconocidos */
                    }
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $consulta->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    try {
                        $consulta->execute();
                        $insertados++;
                    } catch (mysqli_sql_exception $e) {
                        if ($e->getCode() !== 1062) { /* 1062 = fila duplicada: se ignora */
                            throw $e;
                        }
                    }
                }
            }
            $conexion->commit();

            $consulta->close();
            return "Clasificaciones cargadas desde la etapa 1 hasta la etapa $etapa ($insertados registros).";
        } catch (mysqli_sql_exception $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error MySQL al cargar las clasificaciones: " . $e->getMessage();
        } catch (Throwable $e) {
            if ($conexion !== null) {
                $conexion->rollback();
            }
            return "Error al cargar las clasificaciones: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Abre una única conexión, detecta cuál es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $fila = $resultado->fetch_assoc();
            $resultado->free();
            $ultima = (int) ($fila["ultima"] ?? 0);

            if ($ultima === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $ultima,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $ultima),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $ultima),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $ultima),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $ultima)
            ];
        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error al consultar la base de datos: " . $e->getMessage());
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $consulta = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        $consulta->bind_param("i", $etapa);
        $consulta->execute();
        $resultado = $consulta->get_result();
        $fila = $resultado->fetch_assoc();
        $consulta->close();

        if ($fila === null) {
            return "";
        }
        $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);
        $fechaTexto = $fecha !== false ? $fecha->format("d/m/Y") : $fila["fecha"];
        return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fechaTexto;
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $consulta = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        $consulta->bind_param("i", $etapa);
        $consulta->execute();
        $resultado = $consulta->get_result();

        $clasificacion = [];
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => (int) $fila["posicion"],
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo"]
            ];
        }
        $consulta->close();
        return $clasificacion;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $consulta = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        $consulta->bind_param("ii", $hastaEtapa, $hastaEtapa); /* el script tiene dos parámetros */
        $consulta->execute();
        $resultado = $consulta->get_result();

        $clasificacion = [];
        $posicion = 1;
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => $posicion++,
                'dorsal'       => (int) $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo_total"]
            ];
        }
        $consulta->close();
        return $clasificacion;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $consulta = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        $consulta->bind_param("i", $hastaEtapa);
        $consulta->execute();
        $resultado = $consulta->get_result();

        /* La consulta llega ordenada por etapa, equipo y tiempo: se suman los 3 primeros de cada grupo */
        $equipos = [];          /* id_equipo => ['codigo_uci', 'equipo', 'total'] */
        $contadorPorGrupo = []; /* "etapa-equipo" => nº de tiempos ya sumados */
        while ($fila = $resultado->fetch_assoc()) {
            $id = (int) $fila["id_equipo"];
            $grupo = $fila["etapa"] . "-" . $id;

            if (!isset($equipos[$id])) {
                $equipos[$id] = ['codigo_uci' => $fila["codigo_uci"], 'equipo' => $fila["equipo"], 'total' => 0];
            }
            $contadorPorGrupo[$grupo] = ($contadorPorGrupo[$grupo] ?? 0) + 1;
            if ($contadorPorGrupo[$grupo] <= 3) {
                $equipos[$id]['total'] += (int) $fila["tiempo_segundos"];
            }
        }
        $consulta->close();

        uasort($equipos, fn($a, $b) => $a['total'] <=> $b['total']);

        $clasificacion = [];
        $posicion = 1;
        foreach ($equipos as $equipo) {
            $clasificacion[] = [
                'posicion'   => $posicion++,
                'codigo_uci' => $equipo['codigo_uci'],
                'equipo'     => $equipo['equipo'],
                'tiempo'     => sprintf("%02d:%02d:%02d",
                                        intdiv($equipo['total'], 3600),
                                        intdiv($equipo['total'] % 3600, 60),
                                        $equipo['total'] % 60)
            ];
        }
        return $clasificacion;
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
