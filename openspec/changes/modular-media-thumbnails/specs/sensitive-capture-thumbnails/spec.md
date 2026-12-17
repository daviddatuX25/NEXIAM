## ADDED Requirements

### Requirement: OMR gallery cards SHALL use bounded capture thumbnails
The authorized OMR grading gallery SHALL use a fixed low-resolution thumbnail URL for sheet and page cards instead of requesting the full-resolution image. The existing full-resolution URL SHALL remain available for detailed evidence review and shall retain its current source selection and session scope. Thumbnail dimensions/format SHALL be fixed server-side; request parameters SHALL NOT select width, height, crop, or arbitrary source paths.

#### Scenario: Gallery displays a capture derivative
- **WHEN** an authorized reviewer loads a gallery card with valid image evidence
- **THEN** the card requests a server-generated thumbnail no larger than the fixed gallery dimensions and does not request the full-resolution capture

#### Scenario: Detailed review keeps full evidence
- **WHEN** the reviewer opens a sheet or item for detailed inspection
- **THEN** the existing full-resolution authorized evidence URL remains the image source and the OMR scoring/review authority is unchanged

#### Scenario: Thumbnail variant is constrained
- **WHEN** a client submits an unknown image variant or transformation parameters to the capture image route
- **THEN** the server rejects the request or serves only the documented fixed thumbnail variant, never an arbitrary transform

### Requirement: OMR thumbnails SHALL remain encrypted and source-authenticated
Every persisted OMR thumbnail derivative SHALL remain on the private sensitive disk and use a versioned authenticated-encryption envelope. Authentication data SHALL bind the exact source asset path and expected source HMAC. The source HMAC SHALL be verified before generation; the derivative tag SHALL be verified before serving. Existing CBC source asset files and `SensitiveAssetStore::store()` / `read()` behavior SHALL remain unchanged.

#### Scenario: Generate a derivative from an authentic source
- **WHEN** a thumbnail is absent and the current source asset decrypts with its expected HMAC
- **THEN** the system scales the source through the bounded image primitive and stores an authenticated encrypted derivative bound to that path and HMAC

#### Scenario: Reject substituted or tampered derivative
- **WHEN** a derivative is read with a different source path/HMAC or its ciphertext/tag is corrupted
- **THEN** the system does not return the derivative and either regenerates it from a verified current source or returns the safe image-unavailable state

#### Scenario: Preserve legacy source ciphertext
- **WHEN** existing callers read or delete original capture assets
- **THEN** the existing source envelope/API remains compatible and derivative handling does not reinterpret original bytes

### Requirement: OMR thumbnail work SHALL be bounded, non-authoritative, and lifecycle-coupled
The image scaler SHALL accept only content-verified JPEG/PNG/WebP inputs within configured byte, width, height, and pixel limits, apply required display orientation, strip source metadata by re-encoding, and emit a fixed WebP thumbnail. Duplicate derivative generation SHALL be single-flight per source and concurrent decodes SHALL be bounded. Replacing, overwriting, or deleting a source through `SensitiveAssetStore` SHALL invalidate/delete its derivative. OMR thumbnails SHALL use `Cache-Control: private, no-store`; they SHALL NOT become score evidence or affect recognition, identity binding, qualification, or scoring.

#### Scenario: Oversized or invalid source
- **WHEN** a source exceeds byte/dimension/pixel limits, has a MIME mismatch, or cannot be decoded
- **THEN** thumbnail generation fails closed without altering source bytes or authoritative OMR state

#### Scenario: Concurrent gallery requests
- **WHEN** multiple gallery requests ask for the same cold source or many cold sources concurrently
- **THEN** only one derivative is built per source and a bounded concurrency limit prevents unbounded full-image decoding

#### Scenario: Source replacement or deletion
- **WHEN** the source is replaced, overwritten, or deleted through the sensitive-asset store
- **THEN** its sidecar thumbnail is invalidated/deleted and no request can receive it as the current source

#### Scenario: Thumbnail response cannot claim scoring success
- **WHEN** thumbnail generation, decryption, or delivery fails
- **THEN** the gallery shows its existing image-unavailable placeholder and scoring/review status remains unchanged
