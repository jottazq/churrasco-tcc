emailjs.init("vtdnR8mM5HR2eidRf");


document
.getElementById("form-contato")
.addEventListener("submit", function(event){

    event.preventDefault();


    emailjs.send(
        "service_9141xbm",
        "template_r1667gh",
        {

            nome: document.getElementById("nome").value,

            telefone: document.getElementById("telefone").value,

            email: document.getElementById("email").value,

            mensagem: document.getElementById("mensagem").value

        }

    )

    .then(function(){

        mostrarConfirmacao("Mensagem enviada!", "Em breve entraremos em contato.");

        document
        .getElementById("form-contato")
        .reset();

    })


    .catch(function(error){

        alert("Erro ao enviar mensagem. Tente novamente.");

        console.log(error);

    });


});


/* Aviso de "enviado": check verde com fundo transparente (no lugar do alert) */
function mostrarConfirmacao(titulo, texto){

    var antigo = document.querySelector(".confirmacao");
    if (antigo) { antigo.remove(); }

    var caixa = document.createElement("div");
    caixa.className = "confirmacao";
    caixa.setAttribute("role", "status");
    caixa.setAttribute("aria-live", "polite");
    caixa.innerHTML =
        '<div class="confirmacao-cartao">' +
            '<svg class="confirmacao-check" viewBox="0 0 64 64" aria-hidden="true">' +
                '<circle class="fundo" cx="32" cy="32" r="30"/>' +
                '<path class="tracado" d="M19 33.5l9.5 9.5L46 24"/>' +
            '</svg>' +
            '<strong></strong>' +
            '<span></span>' +
        '</div>';
    caixa.querySelector("strong").textContent = titulo;
    caixa.querySelector("span").textContent = texto;
    document.body.appendChild(caixa);

    function fechar(){
        caixa.classList.add("saindo");
        setTimeout(function(){ caixa.remove(); }, 250);
        document.removeEventListener("keydown", aoTeclar);
    }
    function aoTeclar(e){ if (e.key === "Escape") { fechar(); } }

    caixa.addEventListener("click", fechar);
    document.addEventListener("keydown", aoTeclar);
    setTimeout(fechar, 4000);
}
