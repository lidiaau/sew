class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const entrada = document.querySelector("search input");
        entrada.addEventListener("keypress", (evento) => {
            if (evento.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search input").value;

        if (texto !== "") {
            const textoEscapado = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
            const regexp = new RegExp(textoEscapado, "gi");
            const nodos = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let nodo = nodos.nextNode();
            while (nodo) {
                regexp.lastIndex = 0;
                if (regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = nodos.nextNode();
            }

            resultados.forEach(node => {
                const partes = node.textContent.split(new RegExp(`(${textoEscapado})`, "gi"));
                node.replaceWith(...partes.map((parte, indice) => {
                    if (indice % 2 === 0) return document.createTextNode(parte);
                    const marca = document.createElement("mark");
                    marca.textContent = parte;
                    return marca;
                }));
            });
        }
    }

    limpiar_busqueda() {
        document.querySelectorAll("mark").forEach(marca => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });
        document.body.normalize();
    }
}

const buscador = new Buscador();
