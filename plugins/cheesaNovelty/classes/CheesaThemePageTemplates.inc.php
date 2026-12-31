<?php

/**
 * Teks awal halaman yang biasanya dibutuhkan jurnal (dashboard tema > Halaman statis).
 * [Kurung siku] = bagian yang harus dilengkapi pengelola. {name}, {email}, {issn}, {publisher} diisi dari data jurnal di OJS.
 * 'also' = alamat lain yang dianggap halaman yang sama, supaya tidak dibuat dua kali.
 */
class CheesaThemePageTemplates {

	public static function fill($html, $c) {
		$issn = array_filter([$c->getData('printIssn') ? $c->getData('printIssn') . ' (print)' : '', $c->getData('onlineIssn') ? $c->getData('onlineIssn') . ' (online)' : '']);
		$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
		return strtr($html, [
			'{name}' => $h($c->getLocalizedName()),
			'{email}' => $h($c->getData('contactEmail') ?: '[journal email]'),
			'{issn}' => $h($issn ? implode(', ', $issn) : '[ISSN]'),
			'{publisher}' => $h($c->getData('publisherInstitution') ?: '[publisher]'),
		]);
	}

	public static function all() {
		static $t = null;
		if ($t !== null) return $t;
		$p = function ($title, $also, $html) { return ['title' => $title, 'also' => $also, 'html' => $html]; };
		return $t = [
			'authorguidelines' => $p('Author Guidelines', ['author-guidelines', 'guidelines', 'guide'], '<p>Please read these guidelines before preparing a manuscript for {name}. Manuscripts that do not follow them may be returned before review.</p>
<h2>Types of manuscript</h2><ul><li>Original research article: [length limit]</li><li>Review article: [length limit]</li></ul>
<h2>Structure of the manuscript</h2><ol><li>Title, authors, affiliations, and corresponding email</li><li>Abstract ([number] words) and [number] keywords</li><li>Introduction</li><li>Methods</li><li>Results and discussion</li><li>Conclusion</li><li>Acknowledgements and funding</li><li>References</li></ol>
<h2>Tables, figures, and equations</h2><p>Number them in the order they appear, and refer to each one in the text. Figures need a resolution of at least [300] dpi.</p>
<h2>References</h2><p>Use the [citation style] style, and a reference manager such as Mendeley or Zotero. Include a DOI where one exists.</p>
<h2>Submission</h2><p>Submit the manuscript through the online system of the journal. Questions can be sent to {email}.</p>'),
			'templates' => $p('Templates and Forms', ['template', 'forms', 'manuscripttemplate'], '<p>Use these files when preparing a submission to {name}.</p>
<h2>Files for authors</h2><ul><li>Manuscript template: [link]</li><li>Cover letter: [link]</li><li>Copyright transfer or licence form: [link]</li><li>Statement of originality: [link]</li></ul>'),
			'fees' => $p('Author Fees', ['fee', 'apc', 'authorfees', 'publicationfee'], '<p>This page lists every fee that {name} charges.</p>
<table><thead><tr><th>Fee</th><th>Amount</th><th>When it is due</th></tr></thead><tbody><tr><td>Article submission</td><td>[amount or none]</td><td>[when]</td></tr><tr><td>Article publication (APC)</td><td>[amount or none]</td><td>[after acceptance]</td></tr></tbody></table>
<h2>Waivers</h2><p>[Explain who can ask for a waiver or a discount, and how.]</p><h2>Payment</h2><p>[Payment method.] Editorial decisions do not depend on the ability to pay.</p>'),
			'plagiarism' => $p('Plagiarism Policy', ['plagiarismpolicy', 'plagiarism-policy'], '<p>{name} publishes original work only. Every submission is checked for similarity with [software].</p>
<h2>Similarity limit</h2><p>The overall similarity must not exceed [number]%, not counting the references.</p>
<h2>What counts as plagiarism</h2><ul><li>Copying text, data, or figures without citing the source</li><li>Paraphrasing closely without citing the source</li><li>Reusing your own published work without saying so</li></ul>
<h2>What the journal does</h2><p>Before publication, the manuscript is returned or rejected. After publication, the case is handled under the correction and retraction policy.</p>'),
			'aipolicy' => $p('Use of Artificial Intelligence', ['ai-policy', 'ai', 'generativeai'], '<p>This policy covers generative artificial intelligence (AI) tools used by authors, reviewers, and editors of {name}.</p>
<h2>Authors</h2><ul><li>AI tools cannot be listed as authors.</li><li>Authors are responsible for all content, including content made with AI tools.</li><li>Any use beyond language correction must be described in the manuscript, with the name of the tool and its purpose.</li></ul>
<h2>Reviewers and editors</h2><p>Manuscripts are confidential and must not be uploaded to public AI tools.</p>'),
			'faq' => $p('Questions and Answers', ['questions'], '<p>Answers to questions that authors of {name} often ask.</p>
<h2>How do I submit a manuscript?</h2><p>Register or log in, then follow the five steps of the submission form.</p>
<h2>How long does the review take?</h2><p>[Average time to the first decision.]</p>
<h2>Is there a fee?</h2><p>[Short answer, with a link to the page of fees.]</p>
<h2>How do I follow the status of my manuscript?</h2><p>Log in and open the Submissions page. Each manuscript shows its current stage.</p>'),
			'focusscope' => $p('Focus and Scope', ['focus-scope', 'scope', 'aims', 'aimsandscope'], '<p>{name} ({issn}) publishes [types of articles] in [field].</p>
<h2>Aims</h2><p>[What the journal wants to achieve, and for whom.]</p><h2>Scope</h2><ul><li>[Topic 1]</li><li>[Topic 2]</li><li>[Topic 3]</li></ul><h2>Outside the scope</h2><p>[Topics the journal does not publish.]</p>'),
			'peerreviewprocess' => $p('Peer Review Process', ['peerreview', 'peer-review', 'reviewprocess', 'peer-review-process'], '<p>Every manuscript submitted to {name} goes through [double-blind] peer review.</p>
<h2>Steps</h2><ol><li>Initial check by the editor: scope, completeness, and similarity</li><li>Review by at least [two] independent reviewers</li><li>Decision by the editor: accept, revise, resubmit, or decline</li><li>Revision by the authors, with a response to every comment</li><li>Copyediting, layout, proofreading, and publication</li></ol>
<h2>Time</h2><p>The first decision usually takes [number] weeks.</p><h2>Appeals</h2><p>Authors can appeal a decision by writing to {email} and giving their reasons.</p>'),
			'ethics' => $p('Publication Ethics', ['publicationethics', 'publication-ethics', 'malpracticespolicy'], '<p>{name} follows the principles of the Committee on Publication Ethics (COPE). [Say here whether the journal is a member.]</p>
<h2>Duties of authors</h2><ul><li>Submit original work that is not under review elsewhere</li><li>Report data honestly and keep them available</li><li>List everyone who made a real contribution, and nobody else</li><li>Declare conflicts of interest and funding</li></ul>
<h2>Duties of reviewers</h2><ul><li>Keep manuscripts confidential</li><li>Review objectively and on time</li><li>Decline when there is a conflict of interest</li></ul>
<h2>Duties of editors</h2><ul><li>Decide on the basis of quality and relevance only</li><li>Protect the identity of reviewers</li><li>Act on reports of misconduct</li></ul>
<h2>Reporting a concern</h2><p>Write to {email}.</p>'),
			'corrections' => $p('Corrections and Retractions', ['retraction', 'retractions', 'correctionpolicy', 'retractionpolicy'], '<p>{name} corrects the scholarly record when a published article has errors.</p>
<h2>Correction</h2><p>Published when an error affects the article but not its conclusions.</p><h2>Expression of concern</h2><p>Published while a serious concern is under investigation.</p><h2>Retraction</h2><p>Published when the findings are unreliable or there was misconduct. The article stays online and is clearly marked as retracted.</p>
<h2>Reporting an error</h2><p>Write to {email} with the title, the DOI, and a description of the error.</p>'),
			'openaccesspolicy' => $p('Open Access Policy', ['openaccess', 'open-access', 'open-access-policy'], '<p>All articles of {name} are free to read, download, and share from the day they are published. Readers do not need an account.</p>
<h2>Licence</h2><p>Articles are published under the [Creative Commons licence]. Reuse is allowed under its terms, with a citation of the original article.</p>'),
			'copyrightnotice' => $p('Copyright and Licence', ['copyright', 'license', 'licence'], '<p>This notice applies to all articles published in {name}.</p>
<h2>Copyright</h2><p>Copyright of the article is held by [the authors or the journal].</p><h2>Licence</h2><p>Articles are published under the [Creative Commons licence].</p><h2>Self-archiving</h2><p>Authors can deposit [the submitted, accepted, or published version] in a repository, with a link to the article in the journal.</p>'),
			'archiving' => $p('Archiving Policy', ['archivingpolicy', 'digitalarchiving', 'preservation'], '<p>{name} keeps its articles available in the long term.</p>
<h2>Digital preservation</h2><ul><li>[PKP Preservation Network, LOCKSS, or CLOCKSS]</li><li>[National or institutional repository]</li></ul><h2>If the journal stops</h2><p>[Explain where the articles stay available.]</p>'),
			'reviewerguidelines' => $p('Reviewer Guidelines', ['reviewer-guidelines', 'guidelinesforreviewers'], '<p>Thank you for reviewing for {name}. These guidelines help you write a useful review.</p>
<h2>Before you accept</h2><ul><li>Is the topic within your expertise?</li><li>Can you finish within [number] weeks?</li><li>Do you have a conflict of interest?</li></ul>
<h2>What to assess</h2><ul><li>Originality and relevance</li><li>Soundness of the methods</li><li>Support for the conclusions</li><li>Clarity of the writing, tables, and figures</li><li>Quality of the references</li></ul>
<h2>Confidentiality</h2><p>Do not share the manuscript or use its content before it is published.</p>'),
			'publisher' => $p('Publisher', ['aboutpublisher'], '<p>{name} is published by {publisher}.</p><h2>Address</h2><p>[Address]</p><h2>Contact</h2><p>{email}</p>'),
			'indexing' => $p('Abstracting and Indexing', ['indexing-abstracting', 'abstracting'], '<p>{name} ({issn}) is listed in the services below.</p><ul><li>[Service, with a link to the page of the journal there]</li><li>[Service, with a link]</li></ul>'),
			'statistics' => $p('Journal Statistics', ['journalstatistics', 'countrystats'], '<p>Figures of {name} for [period].</p>
<table><thead><tr><th>Measure</th><th>Value</th></tr></thead><tbody><tr><td>Submissions received</td><td>[number]</td></tr><tr><td>Acceptance rate</td><td>[number]%</td></tr><tr><td>Days to the first decision</td><td>[number]</td></tr><tr><td>Days from submission to publication</td><td>[number]</td></tr></tbody></table>'),
		];
	}
}
