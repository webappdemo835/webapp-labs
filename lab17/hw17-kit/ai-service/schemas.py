"""The AI Inference Contract (POST /v1/suggestions). Strict on purpose: STUDENT S1 uses these classes without loosening them."""
from typing import Annotated, Literal
from pydantic import BaseModel, BeforeValidator, ConfigDict, Field, StrictBool, model_validator
import tinynb
from title_rules import trim_title

Cat = Literal["design", "code", "test", "docs"]
Prob = Annotated[float, Field(ge=0, le=1, allow_inf_nan=False)]


class SuggestIn(BaseModel):
    model_config = ConfigDict(extra="forbid", strict=True)
    # trim with the pinned set first (a non-string is left alone so strict mode rejects it), then 1..100 code points
    title: Annotated[str, BeforeValidator(lambda v: trim_title(v) if isinstance(v, str) else v), Field(min_length=1, max_length=100)]


class Scores(BaseModel):
    model_config = ConfigDict(extra="forbid", strict=True)
    design: Prob
    code: Prob
    test: Prob
    docs: Prob


class SuggestOut(BaseModel):
    model_config = ConfigDict(extra="forbid", strict=True)
    category: Cat
    confidence: Prob
    scores: Scores
    model_version: Annotated[str, Field(pattern=r"^tinynb-[0-9a-f]{8}$")]
    needs_review: StrictBool

    @model_validator(mode="after")
    def consistent(self):
        s = self.scores.model_dump()
        if abs(sum(s.values()) - 1.0) > 0.001:
            raise ValueError("scores must sum to 1 (+-0.001)")
        best = max(tinynb.CLASSES, key=lambda c: (s[c], -tinynb.CLASSES.index(c)))
        if self.category != best:
            raise ValueError("category must be the highest score (ties: fixed class order)")
        if self.confidence != s[best]:
            raise ValueError("confidence must equal the score of category")
        return self


class Problem(BaseModel):
    type: str = "about:blank"
    title: str
    status: int
    detail: str | None = None
    errors: dict[str, list[str]] | None = None
