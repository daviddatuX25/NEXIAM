"""Filesystem regressions for read-only unified source mount preparation."""
import os
from pathlib import Path
import runpy
import tempfile
import unittest


class UnifiedSourceMountpointsTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.publisher = runpy.run_path(str(Path(__file__).absolute().parents[2] / 'bin/publish-unified-source-release.py'), run_name='mountpoint_regression')

    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory(prefix='unified-mountpoint-test-')
        self.addCleanup(self.temporary.cleanup)
        self.base = Path(self.temporary.name)
        self.root = self.base / 'source'
        self.root.mkdir()
        self.vendor = self.base / 'vendor-source'
        self.vendor.mkdir()
        self.assets = self.base / 'build-source'
        self.assets.mkdir()
        self.environment = self.base / 'protected.env'
        self.environment.write_bytes(b'SYNTHETIC_ONLY=must-not-be-copied\n')
        (self.root / 'artisan').write_bytes(b'preserved source fixture\n')
        self.plan = {'runtime_mountpoints': [], 'runtime_directory_mountpoints': {}}
        root = self.publisher['ROOT']
        self.volumes = [
            {'type': 'bind', 'source': str(self.root), 'target': root},
            {'type': 'bind', 'source': str(self.vendor), 'target': root + '/vendor'},
            {'type': 'bind', 'source': str(self.assets), 'target': root + '/public/build'},
            {'type': 'volume', 'source': 'synthetic-volume-metadata', 'target': root + '/storage'},
            {'type': 'bind', 'source': str(self.environment), 'target': root + '/.env'},
        ]
        self.tmpfs = {'/tmp': 'rw,mode=1777,size=134217728', root + '/bootstrap/cache': 'rw,mode=1777,size=33554432'}

    def prepare(self):
        self.publisher['_prepare_candidate_mountpoints'](self.root, self.volumes, self.tmpfs, self.plan)

    def verify(self):
        self.publisher['_verify_directory_mountpoints'](self.plan['runtime_directory_mountpoints'])

    def test_readonly_root_has_nested_mount_targets_without_copying_inputs(self):
        self.prepare()
        for relative in ['vendor', 'public/build', 'storage', 'bootstrap/cache']:
            self.assertTrue((self.root / relative).is_dir(), relative)
        self.assertEqual((self.root / '.env').read_bytes(), b'')
        self.assertEqual(self.environment.read_bytes(), b'SYNTHETIC_ONLY=must-not-be-copied\n')
        self.assertEqual((self.root / 'artisan').read_bytes(), b'preserved source fixture\n')
        self.verify()

    def test_missing_empty_target_is_rejected_even_when_source_file_pin_matches(self):
        self.prepare()
        before = self.publisher['tree'](self.root)
        (self.root / 'vendor').rmdir()
        self.assertEqual(self.publisher['tree'](self.root), before)
        with self.assertRaises((FileNotFoundError, self.publisher['Refusal'])):
            self.verify()

    def test_directory_symlink_substitution_is_rejected(self):
        self.prepare()
        (self.root / 'vendor').rmdir()
        (self.root / 'vendor').symlink_to(self.vendor, target_is_directory=True)
        with self.assertRaises(self.publisher['Refusal']):
            self.verify()

    def test_nonempty_file_target_is_not_truncated(self):
        (self.root / '.env').write_bytes(b'existing synthetic bytes')
        with self.assertRaises(self.publisher['Refusal']):
            self.prepare()
        self.assertEqual((self.root / '.env').read_bytes(), b'existing synthetic bytes')

    def test_existing_directory_mode_is_preserved(self):
        directory = self.root / 'storage'
        directory.mkdir(mode=0o750)
        os.chmod(directory, 0o750)
        self.prepare()
        self.assertEqual(directory.stat().st_mode & 0o777, 0o750)
        self.verify()

    def test_directory_permission_drift_is_rejected(self):
        self.prepare()
        directory = self.root / 'vendor'
        os.chmod(directory, 0o750 if directory.stat().st_mode & 0o777 != 0o750 else 0o700)
        with self.assertRaises(self.publisher['Refusal']):
            self.verify()

    def test_unsafe_bind_and_tmpfs_suffixes_never_write_outside_source(self):
        outside = self.base / 'outside'
        root = self.publisher['ROOT']
        for target in [root + '/' + str(outside), root + '/../outside', root + '/.']:
            for kind in ['directory-bind', 'file-bind', 'tmpfs']:
                with self.subTest(target=target, kind=kind):
                    volumes = [] if kind == 'tmpfs' else [{'type': 'bind', 'source': str(self.environment if kind == 'file-bind' else self.vendor), 'target': target}]
                    tmpfs = {target: 'rw'} if kind == 'tmpfs' else {}
                    plan = {'runtime_mountpoints': [], 'runtime_directory_mountpoints': {}}
                    with self.assertRaises(self.publisher['Refusal']):
                        self.publisher['_prepare_candidate_mountpoints'](self.root, volumes, tmpfs, plan)
                    self.assertFalse(outside.exists())

    def test_file_mountpoint_rejects_absolute_and_parent_relative_paths(self):
        outside = self.base / 'outside-file'
        for relative in [str(outside), '../outside-file', '.', '']:
            with self.subTest(relative=relative):
                with self.assertRaises(self.publisher['Refusal']):
                    self.publisher['mountpoint'](self.root, relative)
                self.assertFalse(outside.exists())


if __name__ == '__main__':
    unittest.main()
