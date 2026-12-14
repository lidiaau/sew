class Noticias {
    busqueda;
    url;

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all?api_token=KjeKJb9RuA0i97X5TNeBjamYY6G93xi2oBbr5k7x&language=es&search=";
    }

    buscar() {
        return fetch(this.url + encodeURIComponent(this.busqueda))
            .then(respuesta => respuesta.json());
    }

    procesarInformacion(json) {
        const seccion = document.createElement("section");

        const encabezado = document.createElement("h3");
        encabezado.textContent = "Noticias";
        seccion.appendChild(encabezado);

        json.data.forEach(noticia => {
            const titular = document.createElement("h4");
            titular.textContent = noticia.title;

            const entradilla = document.createElement("p");
            entradilla.textContent = noticia.description;

            const parrafo = document.createElement("p");
            const enlace = document.createElement("a");
            enlace.href = noticia.url;
            enlace.textContent = "Fuente: " + noticia.source;
            parrafo.appendChild(enlace);

            seccion.appendChild(titular);
            seccion.appendChild(entradilla);
            seccion.appendChild(parrafo);
        });

        document.querySelector("main").appendChild(seccion);
    }
}

const noticias = new Noticias("Cofidis + vuelta");
noticias.buscar().then(json => noticias.procesarInformacion(json));