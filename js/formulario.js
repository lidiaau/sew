class Formulario {
    puntuacion;
    dureza;
    descripcion;
    usuario;

    constructor() {
        this.puntuacion = 0;
        const boton = document.querySelector("form button[type='submit']");
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault();
        this.puntuacion = 0;
        const form = event.target.closest("form");

        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="usuario"]').value;

        if (form.querySelector('input[name="numero-etapa"]').value === "13") this.puntuacion++;
        if (form.querySelector('input[name="fecha"]').value === "2026-09-04") this.puntuacion++;
        if (form.querySelector('select[name="salida"]').value === "Almuñécar") this.puntuacion++;
        if (form.querySelector('select[name="llegada"]').value === "Loja") this.puntuacion++;
        if (form.querySelector('select[name="tipo"]').value === "Media montaña") this.puntuacion++;
        const hito = form.querySelector('input[name="hitos"]:checked');
        if (hito !== null && hito.value === "puerto-montana") this.puntuacion++;
        if (form.querySelector('input[name="longitud"]').value === "192.8") this.puntuacion++;
        if (form.querySelector('input[name="desnivel"]').value === "3404") this.puntuacion++;

        this.calificar();
    }

    calificar() {
        const anterior = document.querySelector("form + p");
        if (anterior !== null) anterior.remove();
        const parrafo = document.createElement("p");
        parrafo.textContent = this.usuario + " has obtenido " + this.puntuacion +
            " puntos, la dureza que has asignado a la etapa es " + this.dureza +
            " y tu descripción " + this.descripcion;
        document.querySelector("form").insertAdjacentElement("afterend", parrafo);
    }
}

const formulario = new Formulario();
