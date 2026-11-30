@extends('errors.layout')

@section('code', '403')
@section('title', 'Access Restricted')
@section('badge', 'HTTP 403 • Authorization Required')
@section('heading', 'Access Restricted for Your Role')
@section('message', !empty($exception) && $exception->getMessage() ? $exception->getMessage() : 'You do not have permission to view this university resource. Please return to your authorized workspace or sign in with an authorized account.')
