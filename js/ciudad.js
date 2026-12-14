class Ciudad {
    nombre;
    pais;
    gentilicio;
    poblacion;
    coordenadas;

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
    }

    rellenarAtributos(poblacion, coordenadas) {
        this.poblacion = poblacion;
        this.coordenadas = coordenadas;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul><li>Gentilicio: " + this.gentilicio + "</li>" +
            "<li>Población: " + this.poblacion.toLocaleString("es-ES") + " habitantes</li></ul>";
    }

    escribeCoordenadas() {
        const parrafo = document.createElement("p");
        parrafo.textContent = "Coordenadas: " + this.coordenadas;
        document.querySelector("main section").appendChild(parrafo);
    }

    getMeteorologia() {
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather?q=" + this.nombre + "&mode=xml" + "&units=metric" + "&lang=es" + "&APPID=" + "f7cf21d2811c4e5986f9c7536745ddc0",
            method: 'GET',
            success: (datos) => {
                this.procesarXML(datos);
            }
        });
    }

    procesarXML(datos) {
        const icono = $('weather', datos).attr("icon");
        const descripcion = $('weather', datos).attr("value");
        const temperatura = $('temperature', datos).attr("value");
        const sensacionTermica = $('feels_like', datos).attr("value");
        const humedad = $('humidity', datos).attr("value");
        const humedadUnit = $('humidity', datos).attr("unit");
        const presion = $('pressure', datos).attr("value");
        const presionUnit = $('pressure', datos).attr("unit");
        const velocidadViento = $('speed', datos).attr("value");
        const direccionViento = $('direction', datos).attr("value");

        const zonaHoraria = Number($('timezone', datos).text()) * 1000;
        const amanecer = new Date(Date.parse($('sun', datos).attr("rise") + "Z") + zonaHoraria)
            .toLocaleTimeString("es-ES", { timeZone: "UTC" });
        const anochecer = new Date(Date.parse($('sun', datos).attr("set") + "Z") + zonaHoraria)
            .toLocaleTimeString("es-ES", { timeZone: "UTC" });

        const fecha = new Date().toLocaleDateString("es-ES", { day: "2-digit", month: "2-digit", year: "numeric" });

        const seccion = document.createElement("section");

        const encabezado = document.createElement("h3");
        encabezado.textContent = "El tiempo meteorológico hoy (" + fecha + ")";
        seccion.appendChild(encabezado);

        const imagen = document.createElement("img");
        imagen.src = "https://openweathermap.org/img/wn/" + icono + "@2x.png";
        imagen.alt = descripcion;
        imagen.width = 100;
        imagen.height = 100;
        seccion.appendChild(imagen);

        const lista = document.createElement("ul");
        const datosLista = [
            "Temperatura actual: " + temperatura + " °C",
            "Sensación térmica: " + sensacionTermica + " °C",
            "Humedad: " + humedad + " " + humedadUnit,
            "Presión atmosférica: " + presion + " " + presionUnit,
            "Velocidad del viento: " + velocidadViento + " metros/segundo",
            "Dirección del viento: " + direccionViento + " grados",
            "Hora de la salida de sol: " + amanecer,
            "Hora de la puesta de sol: " + anochecer
        ];
        datosLista.forEach(texto => {
            const elemento = document.createElement("li");
            elemento.textContent = texto;
            lista.appendChild(elemento);
        });
        seccion.appendChild(lista);

        document.querySelector("main").appendChild(seccion);
    }
}


const almunecar = new Ciudad("Almuñécar", "España", "Almuñequero/a");
almunecar.rellenarAtributos(27544, "36.7339, -3.6907");

const seccion = document.createElement("section");

const encabezado = document.createElement("h3");
encabezado.textContent = almunecar.getCiudad() + ", " + almunecar.getPais();
seccion.appendChild(encabezado);

seccion.insertAdjacentHTML("beforeend", almunecar.getInformacionSecundaria());

document.querySelector("main h2").insertAdjacentElement("afterend", seccion);

almunecar.escribeCoordenadas();

almunecar.getMeteorologia();