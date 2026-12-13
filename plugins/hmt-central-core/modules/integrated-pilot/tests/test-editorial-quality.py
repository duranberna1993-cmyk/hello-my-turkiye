import importlib.util, pathlib, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location('quality',ROOT/'tools-editorial-quality.py');mod=importlib.util.module_from_spec(spec);spec.loader.exec_module(mod)
class EditorialTests(unittest.TestCase):
 def test_42_slots(self):
  r=mod.audit();self.assertEqual(len(r['entries']),42)
 def test_no_auto_approval(self):
  r=mod.audit();self.assertEqual(r['totals']['approved'],0)
 def test_both_languages(self):
  r=mod.audit();self.assertEqual({e['lang'] for e in r['entries']},{'tr','en'})
 def test_issue_flags_are_explainable(self):
  r=mod.audit();self.assertTrue(all(isinstance(e['issues'],list) for e in r['entries']))
if __name__=='__main__':unittest.main()
