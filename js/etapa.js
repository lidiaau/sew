class Etapa {
    xml;

    constructor() {
        const selector = document.querySelector("main input[type='file']");
        selector.addEventListener("change", this.cargarArchivo.bind(this));
    }

    cargarArchivo(evento) {
        const archivo = evento.target.files[0];
        if (!archivo) return;

        if (!archivo.type.match(/xml.*/)) {
            this.mostrarError("Error: archivo no válido");
            return;
        }

        const lector = new FileReader();
        lector.onload = (e) => {
            try {
                this.xml = $.parseXML(e.target.result);
            } catch (error) {
                this.mostrarError("Error: el archivo XML no está bien formado");
                return;
            }
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    mostrarError(mensaje) {
        $("main > p").remove();
        $("main").append($("<p></p>").text(mensaje));
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML();   // ejercicio 5
        cargador.leerArchivoKML();

        this.limpiarSelector();               // siempre el último
    }

    actualizarTitulo() {
        const num = $("numero", this.xml).text();
        const salida = $("ciudadInicio", this.xml).text();
        const meta = $("ciudadFinal", this.xml).text();
        const fecha = this.formatearFecha($("fecha", this.xml).text());
        $("main > h2").text("Etapa " + num + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral() {
        const longitud = $("longitudEtapa", this.xml);
        const desnivel = $("desnivel", this.xml);
        const salida = $("coordenadasSalida", this.xml);
        const llegada = $("coordenadasLlegada", this.xml);

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + longitud.text() + " " + longitud.attr("unidad")));
        lista.append($("<li></li>").text("Desnivel acumulado: " + desnivel.text() + " " + desnivel.attr("unidad")));
        lista.append($("<li></li>").text("Coordenadas de la salida: " + this.formatearCoordenadas(salida)));
        lista.append($("<li></li>").text("Coordenadas de la meta: " + this.formatearCoordenadas(llegada)));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.formatearDuracion($("tiempoGanador", this.xml).text())));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));
        const referencias = $("<ul></ul>");
        $("info ref", this.xml).each((i, ref) => {
            const url = $(ref).text();
            const enlace = $("<a></a>").attr("href", url).attr("target", "_blank").text(url);
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main").append(seccion);
    }

    generarClasificaciones() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));
        this.añadirClasificacion(seccion, "Clasificación de la etapa", "clasificadosEtapa clasificado");
        this.añadirClasificacion(seccion, "Clasificación general", "clasificadosGeneral clasificado");
        this.añadirClasificacion(seccion, "Clasificación general por equipos", "gruposClasificados grupoClasificado");
        $("main").append(seccion);
    }

    añadirClasificacion(seccion, titulo, selector) {
        seccion.append($("<h4></h4>").text(titulo));
        const lista = $("<ol></ol>");
        $(selector, this.xml).each((i, elemento) => {
            let texto = $(elemento).attr("nombre");
            const diferencia = $(elemento).attr("diferencia");
            if (diferencia !== undefined) {
                texto += " (+" + this.formatearDuracion(diferencia) + ")";
            }
            lista.append($("<li></li>").text(texto));
        });
        seccion.append(lista);
    }

    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        $("fotos foto", this.xml).each((i, foto) => {
            seccion.append($("<img>").attr("src", $(foto).text()).attr("alt", "Fotografía " + (i + 1) + " de la etapa"));
        });

        $("videos video", this.xml).each((i, video) => {
            const elemento = $("<video controls></video>").attr("width", "640").attr("height", "480");
            elemento.append($("<source>").attr("src", $(video).text()).attr("type", "video/mp4"));
            elemento.append(document.createTextNode("Su navegador no soporta el elemento video"));
            seccion.append(elemento);
        });

        $("podcasts podcast", this.xml).each((i, podcast) => {
            const elemento = $("<audio controls></audio>");
            elemento.append($("<source>").attr("src", $(podcast).text()).attr("type", "audio/mpeg"));
            elemento.append(document.createTextNode("Su navegador no soporta el elemento audio"));
            seccion.append(elemento);
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img>").attr("src", "xml/altimetria.svg").attr("alt", "Gráfico de la altimetría de la etapa"));
        $("main").append(seccion);
    }

    limpiarSelector() {
        $("main > label").remove();
        $("main > input[type='file']").remove();
    }

    formatearFecha(iso) {
        const [anio, mes, dia] = iso.split("-");
        return dia + "/" + mes + "/" + anio;
    }

    formatearDuracion(iso) {
        const partes = iso.match(/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/);
        if (partes === null) return iso;
        const horas = Number(partes[1] ?? 0);
        const minutos = Number(partes[2] ?? 0);
        const segundos = Number(partes[3] ?? 0);
        let texto = "";
        if (horas > 0) texto += horas + " h ";
        if (horas > 0 || minutos > 0) texto += minutos + " min ";
        return texto + segundos + " s";
    }

    formatearCoordenadas(nodo) {
        return "longitud " + nodo.find("longitud").text() + "°, latitud " + nodo.find("latitud").text() +
            "°, altitud " + nodo.find("altitud").text() + " m";
    }
}

class CargadorKML {
    ruta_kml;
    xml;
    puntos_kml;
    salida;

    constructor() {
        this.ruta_kml = "xml/etapa.kml";
        this.puntos_kml = [];
    }

    async leerArchivoKML() {
        try {
            const respuesta = await fetch(this.ruta_kml);
            if (!respuesta.ok) throw new Error("No se pudo cargar " + this.ruta_kml);
            this.xml = await respuesta.text();
            this.procesarArchivoKML();
            this.insertarCapaKML();
        } catch (error) {
            console.log("Error al leer el archivo KML: " + error.message);
        }
    }

    procesarArchivoKML() {
        const documento = new DOMParser().parseFromString(this.xml, "text/xml");
        const coordenadas = documento.querySelector("LineString coordinates").textContent.trim().split(/\s+/);

        this.puntos_kml = coordenadas.map(par => {
            const [longitud, latitud] = par.split(",");
            return [Number(latitud), Number(longitud)];
        });
        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML() {
        const seccion = document.createElement("section");

        const encabezado = document.createElement("h3");
        encabezado.textContent = "Mapa dinámico";
        seccion.appendChild(encabezado);

        const contenedor = document.createElement("div");
        seccion.appendChild(contenedor);
        document.querySelector("main").appendChild(seccion);

        const mapa = L.map(contenedor).setView(this.salida, 10);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

        L.marker(this.salida).addTo(mapa).bindPopup("Salida de la etapa");

        const recorrido = L.polyline(this.puntos_kml, { color: "red", weight: 4 }).addTo(mapa);
        mapa.fitBounds(recorrido.getBounds());
    }
}

const etapa = new Etapa();