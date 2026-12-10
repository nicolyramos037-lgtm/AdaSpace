document.addEventListener("DOMContentLoaded", function () {
    const busca = document.getElementById("curso-busca");
    const filtroModalidade = document.getElementById("filtro-modalidade");
    const filtroNivel = document.getElementById("filtro-nivel");
    const filtroInvestimento = document.getElementById("filtro-investimento");
    const cards = Array.from(document.querySelectorAll(".curso-card"));
    const mensagemVazia = document.getElementById("cursos-sem-resultados");
    const limparFiltros = document.getElementById("limpar-filtros");
    const contador = document.getElementById("cursos-count");

    if (!busca || !filtroModalidade || !filtroNivel || !filtroInvestimento) {
        return;
    }

    function normalizarTexto(texto) {
        return texto
            .toLocaleLowerCase("pt-BR")
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();
    }

    function preencherFiltro(select, atributo) {
        const valores = [
            ...new Set(
                cards
                    .map(function (card) {
                        return card.dataset[atributo];
                    })
                    .filter(Boolean)
            )
        ].sort(function (a, b) {
            return a.localeCompare(b, "pt-BR");
        });

        valores.forEach(function (valor) {
            const option = document.createElement("option");
            option.value = valor;
            option.textContent =
                valor.charAt(0).toLocaleUpperCase("pt-BR")
                + valor.slice(1).toLocaleLowerCase("pt-BR");
            select.appendChild(option);
        });
    }

    preencherFiltro(filtroModalidade, "modalidade");
    preencherFiltro(filtroNivel, "nivel");

    function atualizarContador(quantidade) {
        if (!contador) {
            return;
        }

        contador.textContent = quantidade === 1
            ? "1 curso encontrado"
            : quantidade + " cursos encontrados";
    }

    function aplicarFiltros() {
        const termo = normalizarTexto(busca.value);
        const modalidade = filtroModalidade.value;
        const nivel = filtroNivel.value;
        const investimento = filtroInvestimento.value;
        let quantidadeVisivel = 0;

        cards.forEach(function (card) {
            const titulo = normalizarTexto(
                card.querySelector("h3")?.textContent || ""
            );
            const instituicao = normalizarTexto(
                card.querySelector(".curso-card__institution")?.textContent || ""
            );
            const descricao = normalizarTexto(
                card.querySelector(".curso-card__description")?.textContent || ""
            );
            const modalidadeCard = card.dataset.modalidade || "";
            const nivelCard = card.dataset.nivel || "";

            const correspondeBusca =
                !termo
                || titulo.includes(termo)
                || instituicao.includes(termo)
                || descricao.includes(termo);
            const correspondeModalidade =
                !modalidade || modalidadeCard === modalidade;
            const correspondeNivel = !nivel || nivelCard === nivel;
            const correspondeInvestimento = !investimento || card.dataset.investimento === investimento;
            const mostrar =
                correspondeBusca && correspondeModalidade && correspondeNivel && correspondeInvestimento;

            card.hidden = !mostrar;

            if (mostrar) {
                quantidadeVisivel++;
            }
        });

        atualizarContador(quantidadeVisivel);

        if (mensagemVazia) {
            mensagemVazia.hidden = quantidadeVisivel > 0;
        }
    }

    busca.addEventListener("input", aplicarFiltros);
    filtroModalidade.addEventListener("change", aplicarFiltros);
    filtroNivel.addEventListener("change", aplicarFiltros);
    filtroInvestimento.addEventListener("change", aplicarFiltros);

    if (limparFiltros) {
        limparFiltros.addEventListener("click", function () {
            busca.value = "";
            filtroModalidade.value = "";
            filtroNivel.value = "";
            filtroInvestimento.value = "";
            aplicarFiltros();
            busca.focus();
        });
    }

    atualizarContador(cards.length);
});
