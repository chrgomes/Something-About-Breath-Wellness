<section class="cta-band">
    <div class="container-xl">
        <div class="cta-band__inner">
            <div>
                <h2 class="display-title h1 mb-2"><?= e($title ?? setting('home_final_cta_title')) ?></h2>
                <p class="mb-0 cta-band__text"><?= e($text ?? setting('home_final_cta_body')) ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="/book" class="btn btn-light btn-lg btn-pill">Book a session</a>
                <a href="/contact" class="btn btn-outline-light btn-lg btn-pill">Ask a question</a>
            </div>
        </div>
    </div>
</section>
