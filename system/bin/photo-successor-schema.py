"""Pure classifier for the five additive admission-photo migrations.

The caller supplies normalized schema facts from its own read-only inspector; this
module performs no database, filesystem, or runtime operations.
"""

from __future__ import annotations

from collections.abc import Mapping, Sequence
from typing import Any

MIGRATIONS = (
    "2026_11_02_120000_add_official_form_photo_policy.php",
    "2026_11_02_120001_create_admission_document_photo_preview_receipts.php",
    "2026_11_02_120002_create_admission_document_photo_selection_receipts.php",
    "2026_11_02_120003_create_admission_photo_purpose_acceptance_receipts.php",
    "2026_11_02_120004_add_photo_purpose_acceptance_provenance.php",
)

# Created-table columns are complete, not partial probes. Columns on pre-existing
# tables are limited to the exact column each migration adds.
_PREVIEW_TABLE = "admission_document_photo_preview_receipts"
_SELECTION_TABLE = "admission_document_photo_selection_receipts"
_PURPOSE_TABLE = "admission_photo_purpose_acceptance_receipts"
_POLICY_TABLE = "intake_requirement_policies"
_POSTGRES_IDENTIFIER_LIMIT = 63

_CREATED_COLUMNS = {
    _PREVIEW_TABLE: frozenset(
        {
            "id", "stage_receipt_id", "draft_id", "admission_attempt_id",
            "submission_revision_id", "session_binding_hash", "policy_id",
            "policy_revision", "managed_asset_id", "managed_asset_revision_id",
            "source_checksum", "preview_checksum", "created_at",
        }
    ),
    _SELECTION_TABLE: frozenset(
        {
            "id", "operation_id", "source_kind", "draft_id", "admission_attempt_id",
            "stage_receipt_id", "submission_revision_id", "preview_receipt_id",
            "session_binding_hash", "policy_id", "policy_revision", "managed_asset_id",
            "managed_asset_revision_id", "source_checksum", "selected",
            "selection_fingerprint", "created_at",
        }
    ),
    _PURPOSE_TABLE: frozenset(
        {
            "id", "operation_id", "source_kind", "draft_id", "admission_attempt_id",
            "accepted_by_user_id", "session_binding_hash", "public_policy_id",
            "public_policy_revision_id", "public_policy_revision", "public_policy_digest",
            "photo_purpose_version", "acceptance_fingerprint", "created_at",
        }
    ),
}

# Canonical migration-level column signatures are (type, nullable, default).
# These deliberately describe Blueprint semantics, not a vendor's rendered DDL.
_ID = ("bigint_identity", False, "GENERATED")
_BIGINT = ("unsigned_bigint", False, None)
_UUID = ("uuid", False, None)
_NULLABLE_UUID = ("uuid", True, None)
_NULLABLE_BIGINT = ("unsigned_bigint", True, None)
_CHAR64 = ("char(64)", False, None)
_NULLABLE_CHAR64 = ("char(64)", True, None)
_TIMESTAMP_CURRENT = ("timestamp", False, "CURRENT_TIMESTAMP")
_NULLABLE_HASH = _NULLABLE_CHAR64

_CREATED_COLUMN_SIGNATURES = {
    _PREVIEW_TABLE: {
        "id": _ID,
        "stage_receipt_id": _NULLABLE_BIGINT,
        "draft_id": _NULLABLE_UUID,
        "admission_attempt_id": _NULLABLE_BIGINT,
        "submission_revision_id": _NULLABLE_BIGINT,
        "session_binding_hash": _NULLABLE_HASH,
        "policy_id": _BIGINT,
        "policy_revision": ("unsigned_integer", False, None),
        "managed_asset_id": _UUID,
        "managed_asset_revision_id": _UUID,
        "source_checksum": _CHAR64,
        "preview_checksum": _CHAR64,
        "created_at": _TIMESTAMP_CURRENT,
    },
    _SELECTION_TABLE: {
        "id": _ID,
        "operation_id": ("uuid", False, None),
        "source_kind": ("varchar(16)", False, None),
        "draft_id": _NULLABLE_UUID,
        "admission_attempt_id": _NULLABLE_BIGINT,
        "stage_receipt_id": _NULLABLE_BIGINT,
        "submission_revision_id": _NULLABLE_BIGINT,
        "preview_receipt_id": _NULLABLE_BIGINT,
        "session_binding_hash": _NULLABLE_HASH,
        "policy_id": _BIGINT,
        "policy_revision": ("unsigned_integer", False, None),
        "managed_asset_id": _NULLABLE_UUID,
        "managed_asset_revision_id": _NULLABLE_UUID,
        "source_checksum": _NULLABLE_CHAR64,
        "selected": ("boolean", False, None),
        "selection_fingerprint": _CHAR64,
        "created_at": _TIMESTAMP_CURRENT,
        "purpose_acceptance_receipt_id": _NULLABLE_BIGINT,
        "purpose_acceptance_fingerprint": _NULLABLE_CHAR64,
    },
    _PURPOSE_TABLE: {
        "id": _ID,
        "operation_id": ("uuid", False, None),
        "source_kind": ("varchar(16)", False, None),
        "draft_id": _NULLABLE_UUID,
        "admission_attempt_id": _NULLABLE_BIGINT,
        "accepted_by_user_id": _NULLABLE_BIGINT,
        "session_binding_hash": _NULLABLE_HASH,
        "public_policy_id": _BIGINT,
        "public_policy_revision_id": _BIGINT,
        "public_policy_revision": ("unsigned_integer", False, None),
        "public_policy_digest": _CHAR64,
        "photo_purpose_version": ("unsigned_smallint", False, None),
        "acceptance_fingerprint": _CHAR64,
        "created_at": _TIMESTAMP_CURRENT,
    },
}
_POLICY_COLUMN_SIGNATURE = ("boolean", False, False)
_PROVENANCE_COLUMN_SIGNATURES = {
    (_PREVIEW_TABLE, "purpose_acceptance_receipt_id"): _NULLABLE_BIGINT,
    (_PREVIEW_TABLE, "purpose_acceptance_fingerprint"): _NULLABLE_CHAR64,
    (_SELECTION_TABLE, "purpose_acceptance_receipt_id"): _NULLABLE_BIGINT,
    (_SELECTION_TABLE, "purpose_acceptance_fingerprint"): _NULLABLE_CHAR64,
}

# Named indexes whose old/new identity is material to migration-prefix safety.
_OLD_PREVIEW_INDEXES = {
    "photo_preview_stage_policy_checksum_unique": (
        ("stage_receipt_id", "preview_checksum", "policy_id", "policy_revision"), True,
    ),
    "photo_preview_submission_policy_checksum_unique": (
        ("submission_revision_id", "preview_checksum", "policy_id", "policy_revision"), True,
    ),
}
_NEW_PREVIEW_INDEXES = {
    "photo_preview_stage_acceptance_unique": (
        (
            "stage_receipt_id", "preview_checksum", "policy_id", "policy_revision",
            "purpose_acceptance_receipt_id",
        ),
        True,
    ),
    "photo_preview_submission_acceptance_unique": (
        (
            "submission_revision_id", "preview_checksum", "policy_id", "policy_revision",
            "purpose_acceptance_receipt_id",
        ),
        True,
    ),
}
_INDEXES_001 = _OLD_PREVIEW_INDEXES
_INDEXES_002 = {
    "photo_selection_operation_unique": (("source_kind", "operation_id"), True),
    "photo_selection_attempt_history_index": (("admission_attempt_id", "created_at"), False),
    "photo_selection_draft_history_index": (("draft_id", "created_at"), False),
}
_INDEXES_003 = {
    "photo_purpose_operation_unique": (("source_kind", "operation_id"), True),
    "photo_purpose_attempt_history_index": (("admission_attempt_id", "created_at"), False),
    "photo_purpose_draft_history_index": (("draft_id", "created_at"), False),
}
_INDEX_TABLES = {
    **{name: _PREVIEW_TABLE for name in _OLD_PREVIEW_INDEXES | _NEW_PREVIEW_INDEXES},
    **{name: _SELECTION_TABLE for name in _INDEXES_002},
    **{name: _PURPOSE_TABLE for name in _INDEXES_003},
}


# Each tuple is (constraint name, table, source columns, referenced table,
# referenced columns, delete action). Names follow Laravel's generated FK names;
# explicitly named composite asset FKs retain the migration's literal names.
_FOREIGN_KEYS_001 = frozenset(
    {
        ("admission_document_photo_preview_receipts_stage_receipt_id_foreign", _PREVIEW_TABLE, ("stage_receipt_id",), "admission_document_stage_receipts", ("id",), "RESTRICT"),
        ("admission_document_photo_preview_receipts_draft_id_foreign", _PREVIEW_TABLE, ("draft_id",), "admission_document_drafts", ("id",), "RESTRICT"),
        ("admission_document_photo_preview_receipts_admission_attempt_id_foreign", _PREVIEW_TABLE, ("admission_attempt_id",), "admission_attempts", ("id",), "RESTRICT"),
        ("admission_document_photo_preview_receipts_submission_revision_id_foreign", _PREVIEW_TABLE, ("submission_revision_id",), "admission_document_submission_revisions", ("id",), "RESTRICT"),
        ("admission_document_photo_preview_receipts_policy_id_foreign", _PREVIEW_TABLE, ("policy_id",), _POLICY_TABLE, ("id",), "RESTRICT"),
        ("photo_preview_managed_asset_fk", _PREVIEW_TABLE, ("managed_asset_id", "managed_asset_revision_id"), "managed_asset_revisions", ("asset_id", "revision_id"), "RESTRICT"),
    }
)
_FOREIGN_KEYS_002 = frozenset(
    {
        ("admission_document_photo_selection_receipts_draft_id_foreign", _SELECTION_TABLE, ("draft_id",), "admission_document_drafts", ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_admission_attempt_id_foreign", _SELECTION_TABLE, ("admission_attempt_id",), "admission_attempts", ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_stage_receipt_id_foreign", _SELECTION_TABLE, ("stage_receipt_id",), "admission_document_stage_receipts", ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_submission_revision_id_foreign", _SELECTION_TABLE, ("submission_revision_id",), "admission_document_submission_revisions", ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_preview_receipt_id_foreign", _SELECTION_TABLE, ("preview_receipt_id",), _PREVIEW_TABLE, ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_policy_id_foreign", _SELECTION_TABLE, ("policy_id",), _POLICY_TABLE, ("id",), "RESTRICT"),
        ("photo_selection_managed_asset_fk", _SELECTION_TABLE, ("managed_asset_id", "managed_asset_revision_id"), "managed_asset_revisions", ("asset_id", "revision_id"), "RESTRICT"),
    }
)
_FOREIGN_KEYS_003 = frozenset(
    {
        ("admission_photo_purpose_acceptance_receipts_draft_id_foreign", _PURPOSE_TABLE, ("draft_id",), "admission_document_drafts", ("id",), "RESTRICT"),
        ("admission_photo_purpose_acceptance_receipts_admission_attempt_id_foreign", _PURPOSE_TABLE, ("admission_attempt_id",), "admission_attempts", ("id",), "RESTRICT"),
        ("admission_photo_purpose_acceptance_receipts_accepted_by_user_id_foreign", _PURPOSE_TABLE, ("accepted_by_user_id",), "users", ("id",), "RESTRICT"),
        ("admission_photo_purpose_acceptance_receipts_public_policy_id_foreign", _PURPOSE_TABLE, ("public_policy_id",), "public_policies", ("id",), "RESTRICT"),
        ("admission_photo_purpose_acceptance_receipts_public_policy_revision_id_foreign", _PURPOSE_TABLE, ("public_policy_revision_id",), "public_policy_revisions", ("id",), "RESTRICT"),
    }
)
_FOREIGN_KEYS_004 = frozenset(
    {
        ("admission_document_photo_preview_receipts_purpose_acceptance_receipt_id_foreign", _PREVIEW_TABLE, ("purpose_acceptance_receipt_id",), _PURPOSE_TABLE, ("id",), "RESTRICT"),
        ("admission_document_photo_selection_receipts_purpose_acceptance_receipt_id_foreign", _SELECTION_TABLE, ("purpose_acceptance_receipt_id",), _PURPOSE_TABLE, ("id",), "RESTRICT"),
    }
)

_TABLES = frozenset({_PREVIEW_TABLE, _SELECTION_TABLE, _PURPOSE_TABLE})
_COLUMN_PROBES = frozenset({(_POLICY_TABLE, "include_photo_on_official_form")})
_PROVENANCE_COLUMNS = frozenset(
    {
        (_PREVIEW_TABLE, "purpose_acceptance_receipt_id"),
        (_PREVIEW_TABLE, "purpose_acceptance_fingerprint"),
        (_SELECTION_TABLE, "purpose_acceptance_receipt_id"),
        (_SELECTION_TABLE, "purpose_acceptance_fingerprint"),
    }
)


def _expected_state(prefix: int) -> dict[str, Any]:
    tables = set()
    columns = set()
    column_signatures = {}
    indexes = {}
    foreign_keys = set()
    primary_keys = set()

    if prefix >= 1:
        policy_column = (_POLICY_TABLE, "include_photo_on_official_form")
        columns.add(policy_column)
        column_signatures[policy_column] = _POLICY_COLUMN_SIGNATURE
    if prefix >= 2:
        tables.add(_PREVIEW_TABLE)
        columns.update(((_PREVIEW_TABLE, name) for name in _CREATED_COLUMNS[_PREVIEW_TABLE]))
        primary_keys.add((_PREVIEW_TABLE, ("id",)))
        column_signatures.update(
            {
                (_PREVIEW_TABLE, name): signature
                for name, signature in _CREATED_COLUMN_SIGNATURES[_PREVIEW_TABLE].items()
                if name in _CREATED_COLUMNS[_PREVIEW_TABLE]
            }
        )
        indexes.update(_INDEXES_001)
        foreign_keys.update(_FOREIGN_KEYS_001)
    if prefix >= 3:
        tables.add(_SELECTION_TABLE)
        columns.update(((_SELECTION_TABLE, name) for name in _CREATED_COLUMNS[_SELECTION_TABLE]))
        primary_keys.add((_SELECTION_TABLE, ("id",)))
        column_signatures.update(
            {
                (_SELECTION_TABLE, name): signature
                for name, signature in _CREATED_COLUMN_SIGNATURES[_SELECTION_TABLE].items()
                if name in _CREATED_COLUMNS[_SELECTION_TABLE]
            }
        )
        indexes.update(_INDEXES_002)
        foreign_keys.update(_FOREIGN_KEYS_002)
    if prefix >= 4:
        tables.add(_PURPOSE_TABLE)
        columns.update(((_PURPOSE_TABLE, name) for name in _CREATED_COLUMNS[_PURPOSE_TABLE]))
        primary_keys.add((_PURPOSE_TABLE, ("id",)))
        column_signatures.update(
            {
                (_PURPOSE_TABLE, name): signature
                for name, signature in _CREATED_COLUMN_SIGNATURES[_PURPOSE_TABLE].items()
            }
        )
        indexes.update(_INDEXES_003)
        foreign_keys.update(_FOREIGN_KEYS_003)
    if prefix == 5:
        columns.update(_PROVENANCE_COLUMNS)
        column_signatures.update(_PROVENANCE_COLUMN_SIGNATURES)
        foreign_keys.update(_FOREIGN_KEYS_004)
        indexes = {name: cols for name, cols in indexes.items() if name not in _OLD_PREVIEW_INDEXES}
        indexes.update(_NEW_PREVIEW_INDEXES)

    foreign_keys = {
        (
            name[:_POSTGRES_IDENTIFIER_LIMIT],
            table,
            source_columns,
            referenced_table,
            referenced_columns,
            on_delete,
            True,
        )
        for name, table, source_columns, referenced_table, referenced_columns, on_delete in foreign_keys
    }
    indexes = {
        name: (
            _INDEX_TABLES[name], tuple(columns), is_unique, True, True, True, True, "btree",
        )
        for name, (columns, is_unique) in indexes.items()
    }

    return {
        "tables": frozenset(tables),
        "columns": frozenset(columns),
        "column_signatures": column_signatures,
        "indexes": indexes,
        "primary_keys": frozenset(primary_keys),
        "foreign_keys": frozenset(foreign_keys),
    }


EXPECTED_STATES = tuple(_expected_state(prefix) for prefix in range(len(MIGRATIONS) + 1))


def classify_prefix(applied_migrations: Sequence[str], schema_state: Mapping[str, Any]) -> int | None:
    """Return the exact applied prefix length, or ``None`` for any mismatch.

    ``columns`` is a set of ``(table, column)`` pairs; ``column_signatures``
    maps those pairs to ``(canonical_type, nullable, default)``. ``indexes``
    maps names to ``(table, ordered_columns, unique, valid, ready, predicate_is_null,
    expressions_are_null, access_method)``; ``foreign_keys`` is a set of
    ``(name, table, columns, referenced_table, referenced_columns, on_delete,
    validated)`` tuples. FK names use PostgreSQL's actual 63-byte truncation.
    Unrelated application objects are outside this photo-specific classifier.
    The ledger must be exactly one ordered prefix, with no other entries.
    """
    try:
        applied = tuple(applied_migrations)
        prefix = next(
            (
                size
                for size in range(len(MIGRATIONS) + 1)
                if applied == MIGRATIONS[:size]
            ),
            None,
        )
        if prefix is None:
            return None

        tables = frozenset(schema_state["tables"])
        primary_keys = frozenset(
            (str(table), tuple(columns)) for table, columns in schema_state["primary_keys"]
        )
        columns = frozenset(tuple(column) for column in schema_state["columns"])
        column_signatures = {}
        for column, signature in schema_state["column_signatures"].items():
            type_name, nullable, default = signature
            if not isinstance(nullable, bool):
                return None
            column_signatures[tuple(column)] = (str(type_name).lower(), nullable, default)
        indexes = {}
        for name, signature in schema_state["indexes"].items():
            (
                table, index_columns, is_unique, is_valid, is_ready,
                predicate_is_null, expressions_are_null, access_method,
            ) = signature
            if any(
                not isinstance(value, bool)
                for value in (is_unique, is_valid, is_ready, predicate_is_null, expressions_are_null)
            ):
                return None
            indexes[str(name)] = (
                str(table), tuple(index_columns), is_unique, is_valid, is_ready,
                predicate_is_null, expressions_are_null, str(access_method),
            )
        foreign_keys = set()
        for row in schema_state["foreign_keys"]:
            name, table, source_columns, referenced_table, referenced_columns, on_delete, is_valid = row
            if not isinstance(is_valid, bool):
                return None
            foreign_keys.add(
                (
                    str(name), str(table), tuple(source_columns), str(referenced_table),
                    tuple(referenced_columns), str(on_delete).upper(), is_valid,
                )
            )
        foreign_keys = frozenset(foreign_keys)
    except (KeyError, TypeError, ValueError, AttributeError):
        return None

    expected = EXPECTED_STATES[prefix]
    if (tables & _TABLES) != expected["tables"]:
        return None

    # Existing-table columns are presence probes; newly-created table columns are exact.
    relevant_columns = set(_COLUMN_PROBES | _PROVENANCE_COLUMNS)
    for table in _TABLES:
        relevant_columns.update((table, name) for name in _CREATED_COLUMNS[table])
    observed_columns = columns & relevant_columns
    if observed_columns != expected["columns"]:
        return None
    for table in _TABLES:
        if table in expected["tables"]:
            observed_table_columns = frozenset(pair for pair in columns if pair[0] == table)
            if observed_table_columns != frozenset(pair for pair in expected["columns"] if pair[0] == table):
                return None
    observed_signatures = {
        column: signature
        for column, signature in column_signatures.items()
        if column in relevant_columns
    }
    if observed_signatures != expected["column_signatures"]:
        return None

    if indexes != expected["indexes"]:
        return None

    observed_photo_foreign_keys = frozenset(item for item in foreign_keys if item[1] in _TABLES)
    if observed_photo_foreign_keys != expected["foreign_keys"]:
        return None
    if primary_keys != expected["primary_keys"]:
        return None

    return prefix
