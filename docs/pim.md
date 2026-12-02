# PIM

Installing the optional PIM plugin makes Entity and Collection fields available through base’s field registry. CMS validates their settings and content through the input validation hooks and resolves public references through the `RelationInput` contract. CMS does not require PIM.

Entity fields reference stable identities and render their published revisions. Collection fields provide metadata for dynamic, paginated queries in a renderer. The demo package includes a Blog example.

Builder UI and generic relation metadata live in base. CMS retains its block-definition settings and signed template endpoint; existing CMS input classes delegate to the shared implementation.
