class Carrusel{
    busqueda;
    actual;
    maximo;
    fotografias;
    imagen;

    constructor(busqueda){
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias(){
        $.ajax({
            dataType: "json",
            url: "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?",
            data: {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            },
            method: 'GET',
            success: (datos) => {
                this.procesarJSONFotografias(datos);
                this.mostrarFotografias();
            }
        });
    }

    procesarJSONFotografias(datos){
        this.fotografias = [];
        $.each(datos.items, (i, item) => {
            this.fotografias.push({
                url: item.media.m.replace("_m.", "_z."),
                titulo: item.title
            });
            if (i === this.maximo) {
                return false;
            }
        });
    }

    mostrarFotografias(){
        const articulo = document.createElement("article");

        const encabezado = document.createElement("h2");
        encabezado.textContent = "Instantáneas de LaVuelta";
        articulo.appendChild(encabezado);

        const imagen = document.createElement("img");
        imagen.src = this.fotografias[this.actual].url;
        imagen.alt = this.fotografias[this.actual].titulo;
        articulo.appendChild(imagen);

        document.querySelector("main > h2").insertAdjacentElement("afterend", articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia(){
        this.actual++;
        if (this.actual > this.maximo) {
            this.actual = 0;
        }
        const imagen = document.querySelector("article h2 + img");
        imagen.src = this.fotografias[this.actual].url;
        imagen.alt = this.fotografias[this.actual].titulo;
    }

}

const carrusel = new Carrusel("lavuelta,vueltaaespaña,lavuelta2026");
carrusel.getFotografias();
