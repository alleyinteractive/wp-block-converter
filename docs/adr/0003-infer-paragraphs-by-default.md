# Infer paragraphs by default

_Status: accepted_

Source markup from migrations often has no `<p>` tags: paragraphs are separated by blank lines or by two or more `<br>` elements, the way `wpautop` expects them. Through 2.0.0 the converter dropped every bare top-level text node and promoted each top-level inline element to a paragraph on its own, so `<strong>Note:</strong> some text` lost `some text`. `BlockConverter` now infers paragraphs from top-level runs (see `CONTEXT.md`) and does so by default, in 2.1.0. A final `bool $inferParagraphs = true` constructor argument turns it off and restores 2.0.0 output.

## Considered options

- **Opt-in (`inferParagraphs = false` by default).** Rejected: the old behavior loses content silently, so keeping it as the default keeps the bug as the default. Callers with already-clean HTML are the ones who gain nothing from the change, and they can opt out with one argument. Opt-in also meant every migration had to discover the flag after noticing missing text.
- **Run `wpautop` or a regex pre-pass over the raw HTML.** Rejected: it would add a WordPress dependency or a second parser, and it cannot tell a top-level run from text inside a container. The pass works on the parsed DOM instead, so inferred paragraphs go through the same path as hand-written ones and macros, `onBlock` and embed detection apply to them.

## Consequences

- Output changes for inputs with bare top-level text, adjacent top-level inline elements, or a `<br><br>` inside a hand-written `<p>`. That is a behavior change in a minor release, so the CHANGELOG and README say so directly.
- Replacing per-element promotion of top-level inline tags with runs is part of the same change. With inference off, promotion and the dropping of bare text both remain.
- Inference applies to top-level nodes only. Text inside containers converts as before.
- Only a small part of `wpautop` is reproduced. Its protected-tag handling and list and block-tag spacing rules are out of scope.
