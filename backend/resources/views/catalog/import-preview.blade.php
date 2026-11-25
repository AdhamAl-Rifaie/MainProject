<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Medicine catalog preview · AGZAKHANA</title>
    <style>
        :root { font-family: system-ui, sans-serif; color: #16332b; background: #f5f7f4; }
        body { margin: 0; }
        main { max-width: 78rem; margin: auto; padding: 2.5rem 1rem; }
        h1 { margin: 0; font-size: clamp(2rem,5vw,3.3rem); letter-spacing: -.045em; }
        header { border-bottom: 1px solid #d7e2dc; padding-bottom: 1.25rem; margin-bottom: 1.5rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(min(100%,15rem),1fr)); gap: 1.15rem; }
        article { min-width: 0; overflow: hidden; border-radius: 1rem; background: white; border: 1px solid #d7e2dc; }
        figure { margin: 0; position: relative; background: #eaf0ec; }
        img { display: block; width: 100%; aspect-ratio: 3 / 2; object-fit: cover; }
        figcaption { position: absolute; bottom: .5rem; left: .5rem; background: white; color: #183a2e; border-radius: .35rem; padding: .25rem .5rem; font-size: .75rem; }
        article div { padding: .9rem 1rem; }
        h2 { margin: 0; font-size: 1rem; overflow-wrap: anywhere; }
        article p { color: #46635a; overflow-wrap: anywhere; }
        footer { margin-top: 2rem; }
        a { color: #126046; }
        nav { display: flex; gap: 1rem; margin: 1.25rem 0; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>Medicine catalog preview</h1>
        <p>{{ number_format($medicines->total()) }} imported records · Staged for review</p>
    </header>
    <section class="grid" aria-label="Imported medicines">
        @forelse ($medicines as $medicine)
            <article>
                <figure>
                    <img src="{{ asset('images/catalog-preview/medicine-'.$medicine->preview_image.'.jpg') }}"
                         alt="" loading="lazy" width="900" height="600">
                    <figcaption>Placeholder image</figcaption>
                </figure>
                <div>
                    <h2>{{ $medicine->name }}</h2>
                    @if ($medicine->arabic_name)
                        <p lang="ar" dir="auto">{{ $medicine->arabic_name }}</p>
                    @endif
                    @if ($medicine->company)
                        <p>{{ $medicine->company }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p>No staged records.</p>
        @endforelse
    </section>
    {{ $medicines->links('pagination::simple-tailwind') }}
    <footer>
        Data from <a href="https://github.com/mahmoudfalous/eg-drugs">Egyptian Drug Database by Mahmoud Mohamed</a>
        under <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.
        <a href="{{ asset('images/catalog-preview/credits.txt') }}">Photo credits</a>
    </footer>
</main>
</body>
</html>
