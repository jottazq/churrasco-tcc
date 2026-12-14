// ==========================
// MENU MOBILE (usado em todas as páginas)
// ==========================

function toggleMenu(){
    document.getElementById("menu").classList.toggle("show");
}

// ==========================
// CARROSSEL DE IMAGENS (só roda nas páginas que têm o slider, ex: index.html)
// ==========================

const track = document.querySelector(".slider-track");

if (track){

    const slides = Array.from(document.querySelectorAll(".slide"));
    const dots = document.querySelectorAll(".dot");
    const next = document.querySelector(".next");
    const prev = document.querySelector(".prev");

    const total = slides.length;
    let indice = 0;
    let intervalo;
    let animando = false;

    const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    // Troca de foto.
    //  modo "fade":  a atual some enquanto a nova aparece (automático)
    //  modo "slide": as fotos deslizam para o lado (setas e bolinhas)
    //  direcao: 1 = vai para a direita (próxima), -1 = volta (anterior)
    function ir(n, modo, direcao){

        if (animando || n === indice || total < 2){
            return;
        }
        animando = true;

        const atual = slides[indice];
        const novo = slides[n];
        const dur = reduzir ? 1 : (modo === "fade" ? 1400 : 900);
        const opcoes = { duration: dur, easing: "ease-in-out", fill: "both" };

        novo.classList.add("entrando");

        let animacoes;
        if (modo === "fade"){
            animacoes = [
                atual.animate([{ opacity: 1 }, { opacity: 0 }], opcoes),
                novo.animate([{ opacity: 0 }, { opacity: 1 }], opcoes)
            ];
        } else {
            animacoes = [
                atual.animate([{ transform: "translateX(0)" }, { transform: `translateX(${-100 * direcao}%)` }], opcoes),
                novo.animate([{ transform: `translateX(${100 * direcao}%)` }, { transform: "translateX(0)" }], opcoes)
            ];
        }

        dots.forEach((dot) => dot.classList.remove("active"));
        if (dots[n]) dots[n].classList.add("active");

        animacoes[1].onfinish = () => {
            atual.classList.remove("ativo");
            novo.classList.remove("entrando");
            novo.classList.add("ativo");
            animacoes.forEach((a) => a.cancel());
            indice = n;
            animando = false;
        };
    }

    // Próximo / Anterior

    function proximoSlide(modo){
        ir((indice + 1) % total, modo, 1);
    }

    function slideAnterior(modo){
        ir((indice - 1 + total) % total, modo, -1);
    }

    // Iniciar Carrossel (automático = transição suave, uma some e a outra aparece)

    function iniciarCarrossel(){

        intervalo = setInterval(() => {
            proximoSlide("fade");
        }, 5000);
    }

    // Reiniciar Tempo

    function reiniciar(){

        clearInterval(intervalo);
        iniciarCarrossel();
    }

    // Deixa a seta vermelha só por um instante ao clicar e volta ao normal

    function piscar(botao){

        botao.classList.add("clicada");
        botao.blur();
        setTimeout(() => botao.classList.remove("clicada"), 350);
    }

    // Botão Direita

    if (next){
        next.addEventListener("click", () => {
            piscar(next);
            proximoSlide("slide");
            reiniciar();
        });
    }

    // Botão Esquerda

    if (prev){
        prev.addEventListener("click", () => {
            piscar(prev);
            slideAnterior("slide");
            reiniciar();
        });
    }

    // Clique nos indicadores

    dots.forEach((dot, i) => {
        dot.addEventListener("click", () => {
            ir(i, "slide", i > indice ? 1 : -1);
            reiniciar();
        });
    });

    // Inicialização

    slides[0].classList.add("ativo");
    if (dots[0]) dots[0].classList.add("active");
    iniciarCarrossel();
}

// ==========================
// LIGHTBOX DA GALERIA (só roda nas páginas que têm .galeria, ex: galeria.html)
// ==========================

const galeria = document.querySelector(".galeria");

// (a galeria nova usa o viewer.js; este bloco antigo só roda se existir o #lightbox)
if (galeria && document.getElementById("lightbox")){

    const fotos = document.querySelectorAll(".produto");
    const lightbox = document.getElementById("lightbox");
    const lightboxImg = document.getElementById("lightboxImg");
    const lightboxCaption = document.getElementById("lightboxCaption");
    const lightboxClose = document.getElementById("lightboxClose");
    const lightboxPrev = document.getElementById("lightboxPrev");
    const lightboxNext = document.getElementById("lightboxNext");

    const totalFotos = fotos.length;
    let fotoAtual = 0;

    function abrirLightbox(i){

        fotoAtual = i;

        const img = fotos[i].querySelector("img");

        lightboxImg.src = img.src;
        lightboxImg.alt = img.alt;
        lightboxCaption.textContent = img.alt;

        lightbox.classList.add("show");
        document.body.style.overflow = "hidden";
    }

    function fecharLightbox(){

        lightbox.classList.remove("show");
        document.body.style.overflow = "";
    }

    function fotoAnterior(){

        fotoAtual = (fotoAtual - 1 + totalFotos) % totalFotos;
        abrirLightbox(fotoAtual);
    }

    function proximaFoto(){

        fotoAtual = (fotoAtual + 1) % totalFotos;
        abrirLightbox(fotoAtual);
    }

    fotos.forEach((produto, i) => {
        produto.addEventListener("click", () => abrirLightbox(i));
    });

    if (lightboxClose){
        lightboxClose.addEventListener("click", fecharLightbox);
    }

    if (lightboxPrev){
        lightboxPrev.addEventListener("click", fotoAnterior);
    }

    if (lightboxNext){
        lightboxNext.addEventListener("click", proximaFoto);
    }

    // Fecha clicando fora da imagem

    lightbox.addEventListener("click", (e) => {
        if (e.target === lightbox){
            fecharLightbox();
        }
    });

    // Navegação pelo teclado

    document.addEventListener("keydown", (e) => {

        if (!lightbox.classList.contains("show")) return;

        if (e.key === "Escape") fecharLightbox();
        if (e.key === "ArrowLeft") fotoAnterior();
        if (e.key === "ArrowRight") proximaFoto();
    });
}
