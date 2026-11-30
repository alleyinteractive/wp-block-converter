# WP Block Converter

Converts HTML into WordPress block markup.

## Language

**Run**:
A maximal sequence of adjacent top-level text nodes, inline elements and `<br>` elements, uninterrupted by a block-level element. A run is what paragraph inference operates on.
_Avoid_: chunk, segment, inline group

**Boundary**:
A point inside a run where one inferred paragraph ends and the next begins: two or more newlines in a top-level text node, or two or more consecutive `<br>` elements. Whitespace-only text between `<br>` elements does not interrupt the sequence.
_Avoid_: paragraph break, double break

**Inferred paragraph**:
A paragraph produced from a run's content between boundaries, with no `<p>` in the source. It is converted exactly as a hand-written `<p>` would be. Inside one, a single newline becomes a `<br>`.
_Avoid_: auto paragraph, implied paragraph

**Block-level element**:
A top-level element that ends a run: anything outside the inline set (`INLINE_TAGS` plus `<br>`), plus any element with a registered macro, plus images.
_Avoid_: container

## Relationships

- Paragraph inference applies to **top-level** nodes only; text inside a container is converted as before.
- A hand-written `<p>` is not a run. It splits on `<br><br>` but never on `\n\n`, and its single newlines stay collapsed to spaces.
- A `<br><br>` nested inside an inline element is not a boundary.
- HTML comments are dropped and do not end a run.

## Flagged ambiguities

- "Paragraph" meant both a source `<p>` and a generated block. **Inferred paragraph** is the generated kind; a source `<p>` is just a `<p>`.
