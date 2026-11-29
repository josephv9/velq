# Agent readiness remediation — November 29, 2026

Hostinger scan supplied by owner is dated November 2, 2026; it is not a post-deployment validation.
- Content Signals: search=yes, ai-input=yes, ai-train=no (declared preference; not enforcement). Existing crawler permissions are unchanged.
- Enrich the existing homepage Organization JSON-LD with legal name, published support email, current Instagram and TikTok. No unverified phone/address or directory profile.
- Footer: visible About, contact email, pricing and availability, existing legal links. /about redirects to canonical /our-story/.
- Retail price is unpublished, and ordering is not open; do not fabricate Offer, currency/price or availability. Final approved public retail price is required at launch.
- Explicit static routes for llms.txt and Markdown documents. Root GET/HEAD with explicit acceptable text/markdown returns the public alternate; HTML remains default. Vary: Accept and Link headers advertise resources. Check deployed behavior, including reverse cache and HEAD.
- MCP server card: no operational MCP server exists; SEP-1649 was superseded by SEP-2127, and a fabricated endpoint would be misleading. Defer until there is a real agent interaction use case and verified endpoint.
- Run Hostinger's new scan after deployment; its score is not an AI recommendation measurement.
- Pending owner confirmation: public business telephone and public business address; final retail pricing, finished label and launch status. No private mailing address published.
- No paid tool, plan change or external dependency.
