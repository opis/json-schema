<?php

/*
 * Copyright 2016-2023 Sorin Badea (opis). All Rights Reserved.
 *
 * Permission is hereby granted, free of charge, to any person obtaining a
 * copy of this software and associated documentation files (the "Software"),
 * to deal in the Software without restriction, including without limitation
 * the rights to use, copy, modify, merge, publish, distribute, sublicense,
 * and/or sell copies of the Software, and to permit persons to whom the
 * Software is furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 */

namespace Opis\JsonSchema\Schemas;

use Opis\JsonSchema\{Helper, Keyword, ValidationContext, KeywordValidator};
use Opis\JsonSchema\Keywords\DefaultKeyword;
use Opis\JsonSchema\Info\{DataInfo, SchemaInfo};
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\KeywordValidators\CallbackKeywordValidator;

class ObjectSchema extends AbstractSchema
{
    /** @var Keyword[] */
    protected $before;

    /** @var Keyword[] */
    protected $after;

    /** @var array<string, Keyword[]> */
    protected $types;

    /** @var KeywordValidator|null */
    protected $keywordValidator;

    /**
     * @param SchemaInfo $info
     * @param Keyword[] $before
     * @param Keyword[] $after
     * @param array<string, Keyword[]> $types
     * @param KeywordValidator|null $validator
     */
    public function __construct(SchemaInfo $info, array $before = [], array $after = [], array $types = [], ?KeywordValidator $validator = null)
    {
        parent::__construct($info);
        $this->types = $types;
        $this->before = $before;
        $this->after = $after;
        $this->keywordValidator = $validator;

        if ($validator) {
            while ($next = $validator->next()) {
                $validator = $next;
            }
            $validator->setNext(new CallbackKeywordValidator([$this, 'doValidate']));
        }
    }

    /**
     * @inheritDoc
     */
    public function validate(ValidationContext $context): ?ValidationError
    {
        $context->pushSharedObject($this);
        $error = $this->keywordValidator ? $this->keywordValidator->validate($context) : $this->doValidate($context);
        $context->popSharedObject();
        return $error;
    }

    /**
     * @param ValidationContext $context
     * @return null|ValidationError
     *@internal
     */
    public function doValidate(ValidationContext $context): ?ValidationError
    {
        $error = null;

        if ($this->before) {
            $error = $this->applyKeywords($this->before, $context);
        }

        if (!$error && $this->types && ($type = $context->currentDataType())) {
            if (isset($this->types[$type])) {
                $error = $this->applyKeywords($this->types[$type], $context);
            }

            if (!$error && ($type = Helper::getJsonSuperType($type)) && isset($this->types[$type])) {
                $error = $this->applyKeywords($this->types[$type], $context);
            }

            unset($type);
        }

        if ($this->after) {
            if (!$error) {
                $error = $this->applyKeywords($this->after, $context);
            }

            if ($error) {
                // Defaults are applied even when validation fails, so that
                // missing properties are filled in regardless of which
                // keyword reported the error.
                foreach ($this->after as $keyword) {
                    if ($keyword instanceof DefaultKeyword) {
                        $keyword->validate($context, $this);
                    }
                }
            }
        }

        return $error;
    }

    /**
     * @param Keyword[] $keywords
     * @param ValidationContext $context
     * @return ValidationError|null
     */
    protected function applyKeywords(array $keywords, ValidationContext $context): ?ValidationError
    {
        if ($context->stopAtFirstError()) {
            foreach ($keywords as $keyword) {
                if ($error = $keyword->validate($context, $this)) {
                    return $error;
                }
            }
            return null;
        }

        /** @var null|ValidationError[] $error_list */
        $error_list = null;

        foreach ($keywords as $keyword) {
            if ($error = $keyword->validate($context, $this)) {
                $error_list ??= [];
                $error_list[] = $error;
            }
        }

        if (!$error_list) {
            return null;
        }

        if (count($error_list) === 1) {
            return $error_list[0];
        }

        $info = $context->currentDataInfo();
        $sub_errors = [];

        foreach ($error_list as $error) {
            if ($error->keyword() === 'false') {
                return $error;
            }
            foreach ($error->subErrors() as $sub_error) {
                $sub_errors[] = $sub_error;
            }
        }

        $message = '{keyword} {value} {path}';

        if ($sub_errors) {
            $message = '{keyword} {value} {path}';
            return new ValidationError('multiple', $info, $message, [], $sub_errors);
        }

        return new ValidationError('multiple', $info, $message, [], $error_list);
    }
}
