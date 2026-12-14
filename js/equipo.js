class Ciclista {
    nombre;
    apellidos;
    dorsal;
    fechaNacimiento;
    nacionalidad;

    constructor(nombre, apellidos,dorsal,fechaNacimiento,nacionalidad){
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.dorsal = dorsal;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
    }

    getNombreCompleto(){
        return this.nombre + " - "+this.apellidos;
    }

    getDorsal(){
        return this.dorsal;
    }

    getInformacionAdicional(){
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}


class Equipo {
    nombre;
    codigoUCI;
    pais;
    director;
    categoria;
    direccionWeb;
    alineacion;

    constructor(nombre, codigoUCI, pais) {
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
    }

    rellenarAtributos(director, categoria, direccionWeb) {
        this.director = director;
        this.categoria = categoria;
        this.direccionWeb = direccionWeb;
    }

    datosBasicos() {
        return this.nombre + " (" + this.codigoUCI + ")";
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul><li>Director: " + this.director + "</li>" +
            "<li>Categoría: " + this.categoria + "</li></ul>";
    }

    getPaginaWeb() {
        const parrafo = document.createElement("p");
        const enlace = document.createElement("a");
        enlace.href = this.direccionWeb;
        enlace.textContent = "Ficha oficial de " + this.nombre + " en La Vuelta";
        parrafo.appendChild(enlace);
        document.querySelector("main section").appendChild(parrafo);
    }

    async leerEquipo(){
        try {
            const respuesta = await fetch("js/lavuelta.json");
            if (!respuesta.ok) throw new Error('No se pudo cargar el archivo JSON');
            const datos = await respuesta.json();
            const equipo = datos.equipos.find(equipo => equipo.codigo_uci === this.codigoUCI);
            if (equipo) {
                this.alinearCiclistas(equipo);
                this.mostrarAlineacion();
            } else {
                console.log(`No se encontró el equipo ${this.codigoUCI}`);
            }
        } catch (error) {
            console.log('Error al leer el fichero JSON: ' + error.message);
        }
    }

    alinearCiclistas(equipo){
        this.alineacion = [];
        equipo.corredores.forEach(ciclista => {
            const nuevoCiclista = new Ciclista(
                ciclista.nombre,
                ciclista.apellidos,
                ciclista.dorsal,
                ciclista.fecha_nacimiento,
                ciclista.nacionalidad
            );
            this.alineacion.push(nuevoCiclista);
        });
    }

    mostrarAlineacion(){
        const alineamientoOrdenado = this.alineacion.sort((a, b) => a.getDorsal() - b.getDorsal());

        alineamientoOrdenado.forEach(ciclista => {
            const articulo = document.createElement("article");

            const encabezado = document.createElement("h4");
            encabezado.textContent = ciclista.getNombreCompleto();
            articulo.appendChild(encabezado);

            const imagen = "<img alt=\"simboloCiclista\" src=\"multimedia/bicicleta.png\" width=\"128\" height=\"128\"/>";
            articulo.insertAdjacentHTML("beforeend", imagen);

            const dorsal = document.createElement("p");
            dorsal.textContent = ciclista.getDorsal();
            articulo.appendChild(dorsal);

            const nacimiento = document.createElement("p");
            nacimiento.textContent = ciclista.getInformacionAdicional();
            articulo.appendChild(nacimiento);

            document.querySelector("main h2").nextElementSibling.nextElementSibling.appendChild(articulo);
        })
    }
}

const cofidis = new Equipo("Cofidis", "COF", "Francia");
cofidis.rellenarAtributos("Bingen Fernández y Gorka Gerrikagoitia",
    "UCI ProTeam","https://www.lavuelta.es/es/equipo/COF/cofidis");

const seccion = document.createElement("section");

const encabezado = document.createElement("h3");
encabezado.textContent = cofidis.datosBasicos() + " - " + cofidis.getPais();
seccion.appendChild(encabezado);

seccion.insertAdjacentHTML("beforeend", cofidis.getInformacionSecundaria());

document.querySelector("main h2").insertAdjacentElement("afterend", seccion);

cofidis.getPaginaWeb();

cofidis.leerEquipo();
